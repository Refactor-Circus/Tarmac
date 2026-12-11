<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Parse\Services;

use RefactorCircus\Tarmac\Domains\Parse\Enums\BlockType;
use RefactorCircus\Tarmac\Domains\Parse\Enums\Grounding;
use RefactorCircus\Tarmac\Domains\Parse\Support\Box;
use RefactorCircus\Tarmac\Domains\Parse\Support\ParsedBlock;
use RefactorCircus\Tarmac\Domains\Parse\Support\ParsedDocument;

/**
 * Turns the elements of Bedrock Data Automation's standard output for a
 * document into Tarmac's blocks, in the service's reading order. A table is
 * the Markdown the service wrote for it. Boxes are the service's own
 * (ask for them: bounding boxes are a setting of the project). It reports
 * no confidence for an element, so a block carries none.
 */
final class DataAutomationBlocks
{
    /**
     * @var array<string, BlockType>
     */
    private const array TEXT = [
        'TITLE' => BlockType::Title,
        'SECTION_TITLE' => BlockType::Heading,
        'SECTION_HEADER' => BlockType::Heading,
        'PARAGRAPH' => BlockType::Text,
        'LIST' => BlockType::List,
        'HEADER' => BlockType::Header,
        'FOOTER' => BlockType::Footer,
        'PAGE_NUMBER' => BlockType::Footer,
    ];

    /**
     * @param  list<array<string, mixed>>  $elements
     */
    public function map(array $elements, int $pages = 1): ParsedDocument
    {
        usort($elements, fn (array $a, array $b): int => [$this->page($a), $this->order($a)] <=> [$this->page($b), $this->order($b)]);

        $blocks = [];

        foreach ($elements as $element) {
            $type = match ($element['type'] ?? null) {
                'TABLE' => BlockType::Table,
                'FIGURE' => BlockType::Figure,
                'TEXT' => self::TEXT[is_string($element['sub_type'] ?? null) ? $element['sub_type'] : ''] ?? BlockType::Text,
                default => null,
            };

            if ($type === null) {
                continue;
            }

            $text = $this->text($element, $type);

            if ($text === '' && $type !== BlockType::Figure) {
                continue;
            }

            $pages = max($pages, $this->page($element));
            $blocks[] = new ParsedBlock($this->page($element), $type, $text, $this->box($element), Grounding::Measured);
        }

        return new ParsedDocument($pages, $blocks, ['pages' => $pages]);
    }

    /**
     * @param  array<string, mixed>  $element
     */
    private function text(array $element, BlockType $type): string
    {
        $representation = is_array($element['representation'] ?? null) ? $element['representation'] : [];
        $written = fn (string $key): string => is_string($representation[$key] ?? null) ? trim($representation[$key]) : '';

        if ($type === BlockType::Table) {
            return $written('markdown') !== '' ? $written('markdown') : $written('text');
        }

        if ($type === BlockType::Figure) {
            return implode(' ', array_filter([
                is_string($element['title'] ?? null) ? trim($element['title']) : '',
                is_string($element['summary'] ?? null) ? trim($element['summary']) : '',
                $written('text'),
            ]));
        }

        return $written('text') !== '' ? $written('text') : $written('markdown');
    }

    /**
     * The page an element starts on, counted from 1.
     *
     * @param  array<string, mixed>  $element
     */
    private function page(array $element): int
    {
        $indices = is_array($element['page_indices'] ?? null) ? array_values($element['page_indices']) : [];

        return is_numeric($indices[0] ?? null) ? (int) $indices[0] + 1 : 1;
    }

    /**
     * @param  array<string, mixed>  $element
     */
    private function order(array $element): int
    {
        return is_numeric($element['reading_order'] ?? null) ? (int) $element['reading_order'] : PHP_INT_MAX;
    }

    /**
     * Where the element sits on the page it starts on.
     *
     * @param  array<string, mixed>  $element
     */
    private function box(array $element): ?Box
    {
        $locations = is_array($element['locations'] ?? null) ? array_values($element['locations']) : [];
        $box = is_array($locations[0] ?? null) ? ($locations[0]['bounding_box'] ?? null) : null;

        return is_array($box) ? Box::fromFractions($box['left'] ?? null, $box['top'] ?? null, $box['width'] ?? null, $box['height'] ?? null) : null;
    }
}
