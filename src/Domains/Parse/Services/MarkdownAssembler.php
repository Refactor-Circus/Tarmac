<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Parse\Services;

use RefactorCircus\Tarmac\Domains\Parse\Enums\BlockType;
use RefactorCircus\Tarmac\Domains\Parse\Support\ParsedBlock;

/**
 * A parse's blocks as Markdown, in reading order: one document with a
 * comment where each page starts, or a document per page. Running headers
 * and footers are left out. A heading with a level is that many `#`;
 * without one, a title is `#` and a heading `##`.
 */
final class MarkdownAssembler
{
    /**
     * @param  list<ParsedBlock>  $blocks
     */
    public function assemble(array $blocks): string
    {
        $parts = [];
        $page = null;

        foreach ($blocks as $block) {
            $part = $this->part($block);

            if ($part === null) {
                continue;
            }

            if ($block->page !== $page) {
                $page = $block->page;
                $parts[] = '<!-- page '.$page.' -->';
            }

            $parts[] = $part;
        }

        return implode("\n\n", $parts);
    }

    /**
     * Each page's Markdown, keyed by its number from 1, for every page up
     * to `$pages` (or the last page a block is on): a page with nothing to
     * show is an empty string.
     *
     * @param  list<ParsedBlock>  $blocks
     * @return array<int, string>
     */
    public function pages(array $blocks, int $pages): array
    {
        $parts = [];

        foreach ($blocks as $block) {
            $part = $this->part($block);

            if ($part !== null) {
                $parts[max(1, $block->page)][] = $part;
            }

            $pages = max($pages, $block->page);
        }

        $markdown = [];

        for ($page = 1; $page <= $pages; $page++) {
            $markdown[$page] = implode("\n\n", $parts[$page] ?? []);
        }

        return $markdown;
    }

    /**
     * A block as Markdown, or null for one left out.
     */
    private function part(ParsedBlock $block): ?string
    {
        $text = trim($block->text);

        if ($block->type->furniture() || ($text === '' && $block->type !== BlockType::Figure)) {
            return null;
        }

        return match ($block->type) {
            BlockType::Title => str_repeat('#', $block->level ?? 1).' '.$this->line($text),
            BlockType::Heading => str_repeat('#', $block->level ?? 2).' '.$this->line($text),
            BlockType::Figure => $text === '' ? '*Figure*' : '*Figure: '.$this->line($text).'*',
            default => $text,
        };
    }

    private function line(string $text): string
    {
        return trim((string) preg_replace('/\s+/', ' ', $text));
    }
}
