<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Parse\Contracts;

use RefactorCircus\Tarmac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Tarmac\Domains\Parse\Support\ParsedDocument;
use RefactorCircus\Tarmac\Domains\Parse\Support\PendingParse;

/**
 * Reads a document into blocks. A parser that answers at once returns the
 * parsed document from `begin()`; one that works in the background returns
 * a pending parse, and is asked for the result with `poll()` until it has it.
 * A failure is thrown.
 */
interface Parser
{
    public function begin(DocumentModel $document): ParsedDocument|PendingParse;

    /**
     * The result of a pending parse, or null while it is still being worked on.
     */
    public function poll(DocumentModel $document, string $handle): ?ParsedDocument;
}
