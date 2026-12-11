<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Document\Exceptions;

use RefactorCircus\Tarmac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Tarmac\Exceptions\TarmacException;

/**
 * A document's file could not be written to, or read from, its disk.
 */
final class DocumentFileException extends TarmacException
{
    public static function forMissing(DocumentModel $document): self
    {
        return new self("The file of document [{$document->uuid}] is not on its disk.");
    }

    public static function forUnwritten(string $name): self
    {
        return new self("The file [{$name}] could not be written to the documents disk.");
    }
}
