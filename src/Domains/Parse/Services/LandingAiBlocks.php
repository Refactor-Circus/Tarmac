<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Parse\Services;

use DOMDocument;
use DOMElement;
use DOMXPath;
use RefactorCircus\Tarmac\Domains\Parse\Enums\BlockType;
use RefactorCircus\Tarmac\Domains\Parse\Enums\Grounding;
use RefactorCircus\Tarmac\Domains\Parse\Exceptions\ParserException;
use RefactorCircus\Tarmac\Domains\Parse\Support\Box;
use RefactorCircus\Tarmac\Domains\Parse\Support\ParsedBlock;
use RefactorCircus\Tarmac\Domains\Parse\Support\ParsedDocument;

/**
 * Turns LandingAI's ADE Parse response (Gen1, DPT-2) into Tarmac's blocks,
 * one per chunk, in LandingAI's reading order.
 *
 * - The type is the finer one of the response's `grounding` map when it
 *   has the chunk (`chunkTitle`, `chunkPageNumber`, ...), else the chunk's
 *   own `type`. Marginalia is a header in the top half of its page and a
 *   footer in the bottom half.
 * - The text is the chunk's Markdown without LandingAI's `<a id>` anchors,
 *   with `<::…::>` descriptions unwrapped. A heading's Markdown marks
 *   (`## Terms`) become its level (2) and leave its text. An HTML table
 *   becomes a Markdown table.
 * - Pages are 0-based in the response and 1-based here; boxes are the
 *   page fractions LandingAI measured (`left`, `top`, `right`, `bottom`).
 * - The confidence is the `grounding` map's, when it gives one.
 */
final class LandingAiBlocks
{
    /**
     * @var array<string, BlockType>
     */
    private const array TYPES = [
        'chunktitle' => BlockType::Heading,
        'chunktext' => BlockType::Text,
        'text' => BlockType::Text,
        'chunktable' => BlockType::Table,
        'table' => BlockType::Table,
        'chunkfigure' => BlockType::Figure,
        'figure' => BlockType::Figure,
        'chunklogo' => BlockType::Figure,
        'logo' => BlockType::Figure,
        'chunkcard' => BlockType::Figure,
        'card' => BlockType::Figure,
        'chunkattestation' => BlockType::Figure,
        'attestation' => BlockType::Figure,
        'chunkscancode' => BlockType::Figure,
        'scan_code' => BlockType::Figure,
        'chunkform' => BlockType::Form,
        'chunkkeyvalue' => BlockType::Form,
        'chunkpageheader' => BlockType::Header,
        'chunkpagefooter' => BlockType::Footer,
        'chunkpagenumber' => BlockType::Footer,
    ];

    /**
     * @param  array<array-key, mixed>  $response
     */
    public function map(array $response): ParsedDocument
    {
        $grounding = is_array($response['grounding'] ?? null) ? $response['grounding'] : [];
        $blocks = [];
        $pages = 1;

        foreach (is_array($response['chunks'] ?? null) ? $response['chunks'] : [] as $chunk) {
            if (! is_array($chunk)) {
                continue;
            }

            $id = is_string($chunk['id'] ?? null) ? $chunk['id'] : '';
            $detail = is_array($grounding[$id] ?? null) ? $grounding[$id] : [];
            $place = is_array($chunk['grounding'] ?? null) ? $chunk['grounding'] : $detail;
            $page = is_numeric($place['page'] ?? null) ? max(0, (int) $place['page']) + 1 : 1;
            $box = $this->box($place['box'] ?? null);
            $type = $this->type($detail['type'] ?? null, $chunk['type'] ?? null, $box);
            $text = $this->text(is_string($chunk['markdown'] ?? null) ? $chunk['markdown'] : '', $type);
            [$level, $text] = $type->heading() ? $this->heading($text) : [null, $text];

            if ($text === '' && $type !== BlockType::Figure) {
                continue;
            }

            $confidence = is_numeric($detail['confidence'] ?? null) ? min(1.0, max(0.0, (float) $detail['confidence'])) : null;
            $pages = max($pages, $page);
            $blocks[] = new ParsedBlock($page, $type, $text, $box, Grounding::Measured, $confidence, $level);
        }

        if ($blocks === []) {
            throw ParserException::forUnreadableResult('landing-ai', 'it holds no chunks.');
        }

        $metadata = is_array($response['metadata'] ?? null) ? $response['metadata'] : [];
        $pages = is_numeric($metadata['page_count'] ?? null) && (int) $metadata['page_count'] > 0 ? (int) $metadata['page_count'] : $pages;
        $failed = is_array($metadata['failed_pages'] ?? null) ? count($metadata['failed_pages']) : 0;

        return new ParsedDocument($pages, $blocks, array_filter(['pages' => $pages, 'failed_pages' => $failed]));
    }

    private function type(mixed $detailed, mixed $chunk, ?Box $box): BlockType
    {
        foreach ([$detailed, $chunk] as $name) {
            $name = is_string($name) ? strtolower($name) : '';

            if ($name === 'marginalia' || $name === 'chunkmarginalia') {
                return $box !== null && $box->top + $box->height / 2 < 0.5 ? BlockType::Header : BlockType::Footer;
            }

            if (isset(self::TYPES[$name])) {
                return self::TYPES[$name];
            }
        }

        return BlockType::Other;
    }

    private function text(string $markdown, BlockType $type): string
    {
        $text = (string) preg_replace('/<a\s+id=(["\']).*?\1\s*>\s*<\/a>/i', '', $markdown);
        $text = (string) preg_replace('/<::(.*?)(?::\s*[a-z_ ]+)?::>/s', '$1', $text);
        $text = trim($text);

        return $type === BlockType::Table && stripos($text, '<table') !== false ? $this->table($text) : $text;
    }

    /**
     * A heading's level from its leading Markdown marks, and its text
     * without them; no level when it has none.
     *
     * @return array{0: int|null, 1: string}
     */
    private function heading(string $text): array
    {
        if (preg_match('/^(#{1,6})[ \t]+(.*)$/s', $text, $match) !== 1) {
            return [null, $text];
        }

        return [strlen($match[1]), trim($match[2])];
    }

    /**
     * An HTML table as a Markdown table, its first row the header. A cell
     * spanning columns is repeated across them; a pipe in a cell is escaped.
     * What cannot be read as a table is kept as it came.
     */
    private function table(string $html): string
    {
        $dom = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $loaded = $dom->loadHTML('<?xml encoding="UTF-8"><body>'.$html.'</body>', LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $rows = [];

        foreach ($loaded ? (new DOMXPath($dom))->query('//tr') ?: [] : [] as $tr) {
            $row = [];

            foreach ($tr instanceof DOMElement ? $tr->childNodes : [] as $cell) {
                if (! $cell instanceof DOMElement || ! in_array(strtolower($cell->tagName), ['td', 'th'], true)) {
                    continue;
                }

                $value = str_replace('|', '\|', trim((string) preg_replace('/\s+/u', ' ', $cell->textContent)));
                $span = max(1, min(50, (int) $cell->getAttribute('colspan')));

                array_push($row, ...array_fill(0, $span, $value));
            }

            if ($row !== []) {
                $rows[] = $row;
            }
        }

        if ($rows === []) {
            return $html;
        }

        $width = max(array_map(count(...), $rows));
        $line = fn (array $cells): string => '| '.implode(' | ', array_pad($cells, $width, '')).' |';

        return implode("\n", [$line(array_shift($rows)), $line(array_fill(0, $width, '---')), ...array_map($line, $rows)]);
    }

    private function box(mixed $box): ?Box
    {
        if (! is_array($box) || ! is_numeric($box['left'] ?? null) || ! is_numeric($box['top'] ?? null) || ! is_numeric($box['right'] ?? null) || ! is_numeric($box['bottom'] ?? null)) {
            return null;
        }

        return Box::fromFractions($box['left'], $box['top'], (float) $box['right'] - (float) $box['left'], (float) $box['bottom'] - (float) $box['top']);
    }
}
