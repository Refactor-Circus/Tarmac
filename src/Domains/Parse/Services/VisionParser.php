<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Parse\Services;

use Illuminate\Contracts\Config\Repository;
use Laravel\Ai\Files\Document;
use Laravel\Ai\Files\Image;
use RefactorCircus\Tarmac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Tarmac\Domains\Parse\Agents\ParserAgent;
use RefactorCircus\Tarmac\Domains\Parse\Contracts\Parser;
use RefactorCircus\Tarmac\Domains\Parse\Enums\BlockType;
use RefactorCircus\Tarmac\Domains\Parse\Enums\Grounding;
use RefactorCircus\Tarmac\Domains\Parse\Exceptions\ParserException;
use RefactorCircus\Tarmac\Domains\Parse\Support\Box;
use RefactorCircus\Tarmac\Domains\Parse\Support\ParsedBlock;
use RefactorCircus\Tarmac\Domains\Parse\Support\ParsedDocument;

/**
 * Reads a document with a model: the parser agent is handed the file and
 * answers with its blocks, a PDF a few pages at a call. Works with any model of `tarmac.models.parser`
 * that reads PDFs and images. The boxes are the model's estimate, so every
 * block is `estimated` and carries no confidence.
 */
final class VisionParser implements Parser
{
    public function __construct(
        private readonly Repository $config,
    ) {}

    public function begin(DocumentModel $document): ParsedDocument
    {
        if (! $document->isPdf()) {
            [$blocks, $pages, $usage] = $this->read($document, Image::fromStorage($document->path, $document->disk), 'Transcribe the attached image, "'.$document->name.'", into blocks.');

            return $this->parsed($blocks, max(1, $pages), $usage);
        }

        // A long PDF is read a few pages at a call: one answer holding all
        // of it would run into the model's output limit.
        $step = $this->limit('pages_per_call', 5);
        $calls = $this->limit('max_calls', 40);
        $attachment = Document::fromStorage($document->path, $document->disk);
        $blocks = [];
        $usage = ['input_tokens' => 0, 'output_tokens' => 0];
        $pages = 1;

        for ($call = 1, $from = 1; $from <= $pages; $call++, $from += $step) {
            if ($call > $calls) {
                throw ParserException::forTooLong('vision', $pages, $step * $calls);
            }

            $to = $from + $step - 1;

            [$read, $total, $spent] = $this->read(
                $document,
                $attachment,
                'Transcribe pages '.$from.' to '.$to.' of the attached document, "'.$document->name.'", into blocks, and no other page. If the document ends before page '.$to.', stop where it ends. Report how many pages the whole document has.',
            );

            $pages = max($pages, $total);
            $usage = ['input_tokens' => $usage['input_tokens'] + $spent['input_tokens'], 'output_tokens' => $usage['output_tokens'] + $spent['output_tokens']];

            // Only the pages asked for: what the model volunteered of another
            // page will be read again, or was read already.
            array_push($blocks, ...array_values(array_filter($read, fn (ParsedBlock $block): bool => $block->page >= $from && $block->page <= $to)));
        }

        return $this->parsed($blocks, $pages, $usage);
    }

    /**
     * One call to the parser agent: the blocks it answered with, the page
     * count it reported, and what the call cost.
     *
     * @return array{0: list<ParsedBlock>, 1: int, 2: array{input_tokens: int, output_tokens: int}}
     */
    private function read(DocumentModel $document, Document|Image $attachment, string $prompt): array
    {
        $response = (new ParserAgent)->prompt(
            $prompt,
            [$attachment],
            provider: $this->setting('provider'),
            model: $this->setting('model'),
            timeout: $this->timeout(),
        );

        $blocks = [];

        foreach ((array) ($response['blocks'] ?? []) as $block) {
            if (! is_array($block) || ! is_string($block['text'] ?? null)) {
                continue;
            }

            $blocks[] = new ParsedBlock(
                page: is_numeric($block['page'] ?? null) ? max(1, (int) $block['page']) : 1,
                type: BlockType::fromName($block['type'] ?? null),
                text: $block['text'],
                box: Box::fromFractions($block['left'] ?? null, $block['top'] ?? null, $block['width'] ?? null, $block['height'] ?? null),
                grounding: Grounding::Estimated,
            );
        }

        return [
            $blocks,
            is_numeric($response['pages'] ?? null) ? max(1, (int) $response['pages']) : 1,
            ['input_tokens' => $response->usage->inputTokens, 'output_tokens' => $response->usage->outputTokens],
        ];
    }

    /**
     * @param  list<ParsedBlock>  $blocks
     * @param  array{input_tokens: int, output_tokens: int}  $usage
     */
    private function parsed(array $blocks, int $pages, array $usage): ParsedDocument
    {
        if ($blocks === []) {
            throw ParserException::forUnreadableAnswer('vision');
        }

        return new ParsedDocument($pages, $blocks, $usage);
    }

    public function poll(DocumentModel $document, string $handle): ?ParsedDocument
    {
        throw ParserException::forNotPending('vision');
    }

    private function setting(string $key): ?string
    {
        $value = $this->config->get('tarmac.models.parser.'.$key);

        return is_string($value) && $value !== '' ? $value : null;
    }

    private function limit(string $key, int $default): int
    {
        $value = $this->config->get('tarmac.vision.'.$key);

        return is_numeric($value) && (int) $value > 0 ? (int) $value : $default;
    }

    private function timeout(): int
    {
        $timeout = $this->config->get('tarmac.models.timeout');

        return is_numeric($timeout) && (int) $timeout > 0 ? (int) $timeout : 300;
    }
}
