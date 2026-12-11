<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Extraction\Contracts;

use RefactorCircus\Tarmac\Domains\Extraction\Support\ExtractedFields;
use RefactorCircus\Tarmac\Domains\Parse\Models\ParseModel;

/**
 * Reads the fields of a schema from a completed parse, each with the
 * blocks it was read from. A failure is thrown.
 */
interface Extractor
{
    /**
     * @param  array<array-key, mixed>  $schema
     */
    public function extract(ParseModel $parse, array $schema, ?string $instructions = null): ExtractedFields;
}
