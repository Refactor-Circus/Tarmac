<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Document\Actions;

use Illuminate\Support\Facades\DB;
use RefactorCircus\Keystone\Actions\Action;
use RefactorCircus\Tarmac\Domains\Document\Events\DocumentDeletedActionEvent;
use RefactorCircus\Tarmac\Domains\Document\Events\DocumentDeletingActionEvent;
use RefactorCircus\Tarmac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Tarmac\Domains\Document\Services\DocumentStore;

/**
 * Delete a document: its file, and everything parsed and extracted from it.
 * An adopted document's file is the app's, and stays where it is.
 */
final class DeleteDocumentAction extends Action
{
    public function __construct(
        private readonly DocumentStore $store,
    ) {}

    protected function handle(DocumentModel $document): void
    {
        DocumentDeletingActionEvent::dispatch($document);

        DB::transaction(function () use ($document): void {
            $this->perform($document);
        });

        DocumentDeletedActionEvent::dispatch($document);
    }

    private function perform(DocumentModel $document): void
    {
        $document->delete();

        if (! $document->adopted) {
            $this->store->delete($document);
        }
    }
}
