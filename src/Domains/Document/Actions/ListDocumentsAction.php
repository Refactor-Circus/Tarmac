<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Document\Actions;

use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Database\Eloquent\Model;
use RefactorCircus\Keystone\Actions\Action;
use RefactorCircus\Tarmac\Domains\Document\Data\ListDocumentsData;
use RefactorCircus\Tarmac\Domains\Document\Events\DocumentsListedActionEvent;
use RefactorCircus\Tarmac\Domains\Document\Events\DocumentsListingActionEvent;
use RefactorCircus\Tarmac\Domains\Document\Events\DocumentsListingFailedActionEvent;
use RefactorCircus\Tarmac\Domains\Document\Models\DocumentModel;
use Throwable;

/**
 * Documents, newest first, a cursor page at a time.
 */
final class ListDocumentsAction extends Action
{
    /**
     * @param  Model|null  $owner  Only this person's documents.
     * @return CursorPaginator<int, DocumentModel>
     */
    protected function handle(ListDocumentsData $data = new ListDocumentsData, ?Model $owner = null): CursorPaginator
    {
        DocumentsListingActionEvent::dispatch($data);

        try {
            $result = $this->perform($data, $owner);
        } catch (Throwable $exception) {
            DocumentsListingFailedActionEvent::dispatch($exception, $data);

            throw $exception;
        }

        DocumentsListedActionEvent::dispatch($data);

        return $result;
    }

    /**
     * @param  Model|null  $owner  Only this person's documents.
     * @return CursorPaginator<int, DocumentModel>
     */
    private function perform(ListDocumentsData $data = new ListDocumentsData, ?Model $owner = null): CursorPaginator
    {
        $query = DocumentModel::query();

        if ($owner !== null) {
            $query->where('user_type', $owner->getMorphClass())->where('user_id', (string) $owner->getKey());
        }

        return $query->orderByDesc('id')->cursorPaginate($data->perPage, ['*'], 'cursor', $data->cursor);
    }
}
