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
     * A title's or heading's depth, from 1 to 6, or null.
     */
    public ?int $level;

    /**
     * @param  int  $page  The page, counted from 1.
     * @param  float|null  $confidence  Between 0 and 1, from a parser that measures it.
     * @param  int|null  $level  A title's or heading's depth (1-6), when the parser knows it. Kept only on those types and in that range.
     */
    public function __construct(
        public int $page,
        public BlockType $type,
        public string $text,
        public ?Box $box = null,
        public Grounding $grounding = Grounding::Estimated,
        public ?float $confidence = null,
        ?int $level = null,
    ) {
        $this->level = $type->heading() && $level !== null && $level >= 1 && $level <= 6 ? $level : null;
    }
}
