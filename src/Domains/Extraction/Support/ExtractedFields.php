<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Extraction\Support;

/**
 * What an extractor read from a parse.
 */
final readonly class ExtractedFields
{
    /**
     * @param  list<ExtractedField>  $fields
     * @param  array<string, int>  $usage  What the extraction cost, such as tokens.
     */
    public function __construct(
        public array $fields,
        public array $usage = [],
    ) {}
}
