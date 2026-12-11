<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Extraction\Exceptions;

use RefactorCircus\Tarmac\Exceptions\TarmacException;

/**
 * An extraction could not be run.
 */
final class ExtractionException extends TarmacException
{
    public static function forTooLarge(string $parse, int $bytes, int $limit): self
    {
        return new self("Parse [{$parse}] holds {$bytes} bytes of text, more than the {$limit} of tarmac.limits.model_bytes an extraction hands to the model.");
    }

    public static function forEmptyParse(string $parse): self
    {
        return new self("Parse [{$parse}] has no blocks to extract from.");
    }
}
