<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Document\Actions;

use RefactorCircus\Keystone\Actions\Action;
use RefactorCircus\Tarmac\Domains\Document\Events\DocumentShowingActionEvent;
use RefactorCircus\Tarmac\Domains\Document\Events\DocumentShowingFailedActionEvent;
use RefactorCircus\Tarmac\Domains\Document\Events\DocumentShownActionEvent;
use RefactorCircus\Tarmac\Domains\Document\Models\DocumentModel;
use Throwable;

/**
 * Show a document.
 */
final class ShowDocumentAction extends Action
{
    protected function handle(DocumentModel $document): DocumentModel
    {
        DocumentShowingActionEvent::dispatch($document);

        try {
            $result = $this->perform($document);
        } catch (Throwable $exception) {
            DocumentShowingFailedActionEvent::dispatch($exception, $document);

            throw $exception;
        }

        DocumentShownActionEvent::dispatch($document);

        return $result;
    }

    private function perform(DocumentModel $document): DocumentModel
    {
        return $document;
    }
}
