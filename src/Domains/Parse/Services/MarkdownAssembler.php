<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Parse\Services;

use RefactorCircus\Tarmac\Domains\Parse\Enums\BlockType;
use RefactorCircus\Tarmac\Domains\Parse\Support\ParsedBlock;

/**
 * A parse's blocks as one Markdown document, in reading order, with a
 * comment where each page starts. Running headers and footers are left out.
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
            $text = trim($block->text);

            if ($block->type->furniture() || ($text === '' && $block->type !== BlockType::Figure)) {
                continue;
            }

            if ($block->page !== $page) {
                $page = $block->page;
                $parts[] = '<!-- page '.$page.' -->';
            }

            $parts[] = match ($block->type) {
                BlockType::Title => '# '.$this->line($text),
                BlockType::Heading => '## '.$this->line($text),
                BlockType::Figure => $text === '' ? '*Figure*' : '*Figure: '.$this->line($text).'*',
                default => $text,
            };
        }

        return implode("\n\n", $parts);
    }

    private function line(string $text): string
    {
        return trim((string) preg_replace('/\s+/', ' ', $text));
    }
}
