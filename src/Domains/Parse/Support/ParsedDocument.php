<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Parse\Support;

/**
 * What a parser read from a document: its blocks, in reading order.
 */
final readonly class ParsedDocument
{
    /**
     * @param  list<ParsedBlock>  $blocks
     * @param  array<string, int>  $usage  What the parse cost: tokens, pages.
     */
    public function __construct(
        public int $pages,
        public array $blocks,
        public array $usage = [],
    ) {}
}
