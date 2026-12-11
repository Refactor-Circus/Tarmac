<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Extraction\Actions;

use Illuminate\Contracts\Pagination\CursorPaginator;
use RefactorCircus\Keystone\Actions\Action;
use RefactorCircus\Tarmac\Domains\Extraction\Data\ListExtractionsData;
use RefactorCircus\Tarmac\Domains\Extraction\Events\ExtractionsListedActionEvent;
use RefactorCircus\Tarmac\Domains\Extraction\Events\ExtractionsListingActionEvent;
use RefactorCircus\Tarmac\Domains\Extraction\Models\ExtractionModel;
use RefactorCircus\Tarmac\Domains\Parse\Models\ParseModel;

/**
 * The extractions made from a parse, newest first, a cursor page at a time.
 */
final class ListExtractionsAction extends Action
{
    /**
     * @return CursorPaginator<int, ExtractionModel>
     */
    protected function handle(ParseModel $parse, ListExtractionsData $data = new ListExtractionsData): CursorPaginator
    {
        ExtractionsListingActionEvent::dispatch($parse);

        $result = $this->perform($parse, $data);

        ExtractionsListedActionEvent::dispatch($parse);

        return $result;
    }

    /**
     * @return CursorPaginator<int, ExtractionModel>
     */
    private function perform(ParseModel $parse, ListExtractionsData $data): CursorPaginator
    {
        return ExtractionModel::query()->with('parse')->where('parse_id', $parse->id)->orderByDesc('id')->cursorPaginate($data->perPage, ['*'], 'cursor', $data->cursor);
    }
}
