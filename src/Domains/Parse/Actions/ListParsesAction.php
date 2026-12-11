<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Parse\Actions;

use Illuminate\Contracts\Pagination\CursorPaginator;
use RefactorCircus\Keystone\Actions\Action;
use RefactorCircus\Tarmac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Tarmac\Domains\Parse\Data\ListParsesData;
use RefactorCircus\Tarmac\Domains\Parse\Events\ParsesListedActionEvent;
use RefactorCircus\Tarmac\Domains\Parse\Events\ParsesListingActionEvent;
use RefactorCircus\Tarmac\Domains\Parse\Models\ParseModel;

/**
 * The parses of a document, newest first, a cursor page at a time.
 */
final class ListParsesAction extends Action
{
    /**
     * @return CursorPaginator<int, ParseModel>
     */
    protected function handle(DocumentModel $document, ListParsesData $data = new ListParsesData): CursorPaginator
    {
        ParsesListingActionEvent::dispatch($document);

        $result = $this->perform($document, $data);

        ParsesListedActionEvent::dispatch($document);

        return $result;
    }

    /**
     * @return CursorPaginator<int, ParseModel>
     */
    private function perform(DocumentModel $document, ListParsesData $data): CursorPaginator
    {
        return ParseModel::query()->with('document')->where('document_id', $document->id)->orderByDesc('id')->cursorPaginate($data->perPage, ['*'], 'cursor', $data->cursor);
    }
}
