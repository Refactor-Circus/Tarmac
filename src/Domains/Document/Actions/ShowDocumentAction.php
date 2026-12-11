<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Document\Actions;

use RefactorCircus\Keystone\Actions\Action;
use RefactorCircus\Tarmac\Domains\Document\Events\DocumentShowingActionEvent;
use RefactorCircus\Tarmac\Domains\Document\Events\DocumentShownActionEvent;
use RefactorCircus\Tarmac\Domains\Document\Models\DocumentModel;

/**
 * Show a document.
 */
final class ShowDocumentAction extends Action
{
    protected function handle(DocumentModel $document): DocumentModel
    {
        DocumentShowingActionEvent::dispatch($document);

        $result = $this->perform($document);

        DocumentShownActionEvent::dispatch($document);

        return $result;
    }

    private function perform(DocumentModel $document): DocumentModel
    {
        return $document;
    }
}
