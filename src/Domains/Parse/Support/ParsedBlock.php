<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Parse\Support;

use RefactorCircus\Tarmac\Domains\Parse\Enums\BlockType;
use RefactorCircus\Tarmac\Domains\Parse\Enums\Grounding;

/**
 * One block a parser read: a paragraph, a table (as a Markdown table), a
 * figure's caption, with the page and box it was read from.
 */
final readonly class ParsedBlock
{
    /**
     * @param  int  $page  The page, counted from 1.
     * @param  float|null  $confidence  Between 0 and 1, from a parser that measures it.
     */
    public function __construct(
        public int $page,
        public BlockType $type,
        public string $text,
        public ?Box $box = null,
        public Grounding $grounding = Grounding::Estimated,
        public ?float $confidence = null,
    ) {}
}
