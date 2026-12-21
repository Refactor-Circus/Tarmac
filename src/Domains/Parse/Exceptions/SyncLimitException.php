<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Parse\Exceptions;

use RefactorCircus\Tarmac\Exceptions\TarmacException;
use Throwable;

/**
 * A parsing service refused to read a document at once because it is over
 * the limit of its synchronous call; a background job may still read it.
 */
final class SyncLimitException extends TarmacException
{
    public static function forDocument(string $service, string $document, string $reason, ?Throwable $previous = null): self
    {
        return new self("{$service} will not parse document [{$document}] at once: {$reason}", previous: $previous);
    }
}
