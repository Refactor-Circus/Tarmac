<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Analysis\Actions;

use Illuminate\Contracts\Pagination\CursorPaginator;
use RefactorCircus\Keystone\Actions\Action;
use RefactorCircus\Tarmac\Domains\Analysis\Data\ListAnalysesData;
use RefactorCircus\Tarmac\Domains\Analysis\Events\AnalysesListedActionEvent;
use RefactorCircus\Tarmac\Domains\Analysis\Events\AnalysesListingActionEvent;
use RefactorCircus\Tarmac\Domains\Analysis\Events\AnalysesListingFailedActionEvent;
use RefactorCircus\Tarmac\Domains\Analysis\Models\AnalysisModel;
use RefactorCircus\Tarmac\Domains\Parse\Models\ParseModel;
use Throwable;

/**
 * The analyses made of a parse, newest first, a cursor page at a time.
 */
final class ListAnalysesAction extends Action
{
    /**
     * @return CursorPaginator<int, AnalysisModel>
     */
    protected function handle(ParseModel $parse, ListAnalysesData $data = new ListAnalysesData): CursorPaginator
    {
        AnalysesListingActionEvent::dispatch($parse);

        try {
            $result = $this->perform($parse, $data);
        } catch (Throwable $exception) {
            AnalysesListingFailedActionEvent::dispatch($exception, $parse);

            throw $exception;
        }

        AnalysesListedActionEvent::dispatch($parse);

        return $result;
    }

    /**
     * @return CursorPaginator<int, AnalysisModel>
     */
    private function perform(ParseModel $parse, ListAnalysesData $data): CursorPaginator
    {
        $query = AnalysisModel::query()->with('parse')->where('parse_id', $parse->id);

        if ($data->kind !== null) {
            $query->where('kind', $data->kind);
        }

        return $query->orderByDesc('id')->cursorPaginate($data->perPage, ['*'], 'cursor', $data->cursor);
    }
}
