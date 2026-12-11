<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Parse\Services;

use RefactorCircus\Tarmac\Domains\Parse\Enums\BlockType;
use RefactorCircus\Tarmac\Domains\Parse\Enums\Grounding;
use RefactorCircus\Tarmac\Domains\Parse\Support\Box;
use RefactorCircus\Tarmac\Domains\Parse\Support\ParsedBlock;
use RefactorCircus\Tarmac\Domains\Parse\Support\ParsedDocument;

/**
 * Turns Textract's `Blocks` into Tarmac's. With the LAYOUT feature each
 * layout block (a title, a paragraph, a list, a table) becomes one block, in
 * Textract's reading order; without it each line and each table does. A
 * table is rendered as a Markdown table from its cells. Boxes are Textract's
 * own, and a block's confidence is the least confident line it holds.
 */
final class TextractBlocks
{
    /**
     * @var array<string, BlockType>
     */
    private const array LAYOUT = [
        'LAYOUT_TITLE' => BlockType::Title,
        'LAYOUT_SECTION_HEADER' => BlockType::Heading,
        'LAYOUT_TEXT' => BlockType::Text,
        'LAYOUT_LIST' => BlockType::List,
        'LAYOUT_TABLE' => BlockType::Table,
        'LAYOUT_FIGURE' => BlockType::Figure,
        'LAYOUT_KEY_VALUE' => BlockType::Form,
        'LAYOUT_HEADER' => BlockType::Header,
        'LAYOUT_FOOTER' => BlockType::Footer,
        'LAYOUT_PAGE_NUMBER' => BlockType::Footer,
    ];

    /**
     * @param  list<array<string, mixed>>  $blocks
     */
    public function map(array $blocks): ParsedDocument
    {
        $byId = [];
        $pages = 1;

        foreach ($blocks as $block) {
            if (is_string($block['Id'] ?? null)) {
                $byId[$block['Id']] = $block;
            }

            $pages = max($pages, $this->page($block));
        }

        $layout = array_values(array_filter($blocks, fn (array $block): bool => isset(self::LAYOUT[$this->kind($block)])));

        $parsed = $layout === [] ? $this->fromLines($blocks, $byId) : $this->fromLayout($layout, $blocks, $byId);

        return new ParsedDocument($pages, $parsed, ['pages' => $pages]);
    }

    /**
     * @param  list<array<string, mixed>>  $layout
     * @param  list<array<string, mixed>>  $blocks
     * @param  array<string, array<string, mixed>>  $byId
     * @return list<ParsedBlock>
     */
    private function fromLayout(array $layout, array $blocks, array $byId): array
    {
        $tables = $this->ofKind($blocks, 'TABLE');

        // A list's items are layout blocks of their own; the list holds them.
        $nested = [];

        foreach ($layout as $block) {
            if ($this->kind($block) === 'LAYOUT_LIST') {
                array_push($nested, ...$this->children($block));
            }
        }

        $parsed = [];

        foreach ($layout as $block) {
            if (in_array($block['Id'] ?? null, $nested, true)) {
                continue;
            }

            $type = self::LAYOUT[$this->kind($block)];
            $box = $this->box($block);
            $table = $type === BlockType::Table ? $this->tableUnder($block, $tables) : null;

            [$text, $confidence] = $table === null ? $this->lines($block, $byId) : [$this->table($table, $byId), $this->confidence($table)];

            if ($text === '' && $type !== BlockType::Figure) {
                continue;
            }

            $parsed[] = new ParsedBlock($this->page($block), $type, $text, $box, Grounding::Measured, $confidence ?? $this->confidence($block));
        }

        return $parsed;
    }

    /**
     * @param  list<array<string, mixed>>  $blocks
     * @param  array<string, array<string, mixed>>  $byId
     * @return list<ParsedBlock>
     */
    private function fromLines(array $blocks, array $byId): array
    {
        $tables = $this->ofKind($blocks, 'TABLE');
        $found = [];

        foreach ($tables as $table) {
            $found[] = new ParsedBlock($this->page($table), BlockType::Table, $this->table($table, $byId), $this->box($table), Grounding::Measured, $this->confidence($table));
        }

        foreach ($this->ofKind($blocks, 'LINE') as $line) {
            $box = $this->box($line);

            // A line inside a table was read with its table.
            foreach ($tables as $table) {
                $around = $this->box($table);

                if ($box !== null && $around !== null && $this->page($table) === $this->page($line) && $box->overlap($around) > 0.5) {
                    continue 2;
                }
            }

            if (is_string($line['Text'] ?? null) && trim($line['Text']) !== '') {
                $found[] = new ParsedBlock($this->page($line), BlockType::Text, $line['Text'], $box, Grounding::Measured, $this->confidence($line));
            }
        }

        usort($found, fn (ParsedBlock $a, ParsedBlock $b): int => [$a->page, $a->box->top ?? 0.0, $a->box->left ?? 0.0] <=> [$b->page, $b->box->top ?? 0.0, $b->box->left ?? 0.0]);

        return $found;
    }

    /**
     * The text of the lines under a layout block, and the confidence of the
     * least certain of them.
     *
     * @param  array<string, mixed>  $block
     * @param  array<string, array<string, mixed>>  $byId
     * @return array{0: string, 1: float|null}
     */
    private function lines(array $block, array $byId): array
    {
        $text = [];
        $confidence = null;

        foreach ($this->children($block) as $id) {
            $child = $byId[$id] ?? null;

            if ($child === null) {
                continue;
            }

            if ($this->kind($child) === 'LINE' && is_string($child['Text'] ?? null)) {
                $text[] = $child['Text'];
                $read = $this->confidence($child);
                $confidence = $read === null ? $confidence : min($confidence ?? 1.0, $read);
            } elseif (isset(self::LAYOUT[$this->kind($child)])) {
                [$inner, $read] = $this->lines($child, $byId);

                if ($inner !== '') {
                    $text[] = $inner;
                    $confidence = $read === null ? $confidence : min($confidence ?? 1.0, $read);
                }
            }
        }

        return [implode("\n", $text), $confidence];
    }

    /**
     * A TABLE block as a Markdown table, its first row as the header.
     *
     * @param  array<string, mixed>  $table
     * @param  array<string, array<string, mixed>>  $byId
     */
    private function table(array $table, array $byId): string
    {
        $grid = [];
        $columns = 0;

        foreach ($this->children($table) as $id) {
            $cell = $byId[$id] ?? null;

            if ($cell === null || $this->kind($cell) !== 'CELL' || ! is_numeric($cell['RowIndex'] ?? null) || ! is_numeric($cell['ColumnIndex'] ?? null)) {
                continue;
            }

            $grid[(int) $cell['RowIndex']][(int) $cell['ColumnIndex']] = $this->words($cell, $byId);
            $columns = max($columns, (int) $cell['ColumnIndex']);
        }

        if ($grid === [] || $columns === 0) {
            return '';
        }

        ksort($grid);
        $rows = [];

        foreach ($grid as $cells) {
            $row = [];

            for ($column = 1; $column <= $columns; $column++) {
                $row[] = str_replace(['|', "\n"], ['\|', ' '], $cells[$column] ?? '');
            }

            $rows[] = '| '.implode(' | ', $row).' |';
        }

        array_splice($rows, 1, 0, ['|'.str_repeat(' --- |', $columns)]);

        return implode("\n", $rows);
    }

    /**
     * @param  array<string, mixed>  $cell
     * @param  array<string, array<string, mixed>>  $byId
     */
    private function words(array $cell, array $byId): string
    {
        $words = [];

        foreach ($this->children($cell) as $id) {
            $child = $byId[$id] ?? [];

            if ($this->kind($child) === 'WORD' && is_string($child['Text'] ?? null)) {
                $words[] = $child['Text'];
            } elseif ($this->kind($child) === 'SELECTION_ELEMENT') {
                $words[] = ($child['SelectionStatus'] ?? null) === 'SELECTED' ? '[x]' : '[ ]';
            }
        }

        return implode(' ', $words);
    }

    /**
     * The TABLE block a LAYOUT_TABLE block frames, when Textract read one.
     *
     * @param  array<string, mixed>  $layout
     * @param  list<array<string, mixed>>  $tables
     * @return array<string, mixed>|null
     */
    private function tableUnder(array $layout, array $tables): ?array
    {
        $frame = $this->box($layout);
        $best = null;
        $most = 0.5;

        foreach ($tables as $table) {
            $box = $this->box($table);

            if ($frame === null || $box === null || $this->page($table) !== $this->page($layout)) {
                continue;
            }

            $overlap = $frame->overlap($box);

            if ($overlap > $most) {
                $most = $overlap;
                $best = $table;
            }
        }

        return $best;
    }

    /**
     * @param  list<array<string, mixed>>  $blocks
     * @return list<array<string, mixed>>
     */
    private function ofKind(array $blocks, string $kind): array
    {
        return array_values(array_filter($blocks, fn (array $block): bool => $this->kind($block) === $kind));
    }

    /**
     * @param  array<string, mixed>  $block
     */
    private function kind(array $block): string
    {
        return is_string($block['BlockType'] ?? null) ? $block['BlockType'] : '';
    }

    /**
     * @param  array<string, mixed>  $block
     */
    private function page(array $block): int
    {
        return is_numeric($block['Page'] ?? null) ? max(1, (int) $block['Page']) : 1;
    }

    /**
     * @param  array<string, mixed>  $block
     */
    private function confidence(array $block): ?float
    {
        return is_numeric($block['Confidence'] ?? null) ? min(1.0, max(0.0, (float) $block['Confidence'] / 100)) : null;
    }

    /**
     * @param  array<string, mixed>  $block
     */
    private function box(array $block): ?Box
    {
        $geometry = $block['Geometry'] ?? null;
        $box = is_array($geometry) ? ($geometry['BoundingBox'] ?? null) : null;

        return is_array($box) ? Box::fromFractions($box['Left'] ?? null, $box['Top'] ?? null, $box['Width'] ?? null, $box['Height'] ?? null) : null;
    }

    /**
     * The ids of a block's children.
     *
     * @param  array<string, mixed>  $block
     * @return list<string>
     */
    private function children(array $block): array
    {
        $ids = [];

        foreach ((array) ($block['Relationships'] ?? []) as $relationship) {
            if (is_array($relationship) && ($relationship['Type'] ?? null) === 'CHILD') {
                foreach ((array) ($relationship['Ids'] ?? []) as $id) {
                    if (is_string($id)) {
                        $ids[] = $id;
                    }
                }
            }
        }

        return $ids;
    }
}
