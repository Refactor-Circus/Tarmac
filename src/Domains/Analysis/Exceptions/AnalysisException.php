<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Analysis\Exceptions;

use RefactorCircus\Tarmac\Exceptions\TarmacException;

/**
 * An analysis could not be run.
 */
final class AnalysisException extends TarmacException
{
    public static function forTooLarge(string $parse, int $bytes, int $limit): self
    {
        return new self("Parse [{$parse}] gives the model {$bytes} bytes of text, more than the {$limit} of tarmac.limits.model_bytes.");
    }

    public static function forEmptyParse(string $parse): self
    {
        return new self("Parse [{$parse}] has no blocks to analyse.");
    }

    /**
     * @param  list<string>  $problems
     */
    public static function forUnusableSchema(array $problems): self
    {
        return new self('The model proposed a schema Tarmac cannot extract with: '.implode(' ', $problems));
    }

    public static function forUnreadableSchema(): self
    {
        return new self('The model proposed a schema that is not JSON.');
    }
}
