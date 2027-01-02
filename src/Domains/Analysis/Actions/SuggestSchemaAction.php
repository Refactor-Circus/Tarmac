<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Analysis\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RefactorCircus\Keystone\Actions\Action;
use RefactorCircus\Tarmac\Domains\Analysis\Data\SuggestSchemaData;
use RefactorCircus\Tarmac\Domains\Analysis\Enums\AnalysisKind;
use RefactorCircus\Tarmac\Domains\Analysis\Enums\AnalysisStatus;
use RefactorCircus\Tarmac\Domains\Analysis\Events\AnalysisRequestedActionEvent;
use RefactorCircus\Tarmac\Domains\Analysis\Events\AnalysisRequestingActionEvent;
use RefactorCircus\Tarmac\Domains\Analysis\Events\AnalysisRequestingFailedActionEvent;
use RefactorCircus\Tarmac\Domains\Analysis\Models\AnalysisModel;
use RefactorCircus\Tarmac\Domains\Parse\Enums\ParseStatus;
use RefactorCircus\Tarmac\Domains\Parse\Models\ParseModel;
use Throwable;

/**
 * Ask for a schema of the fields a parsed document holds, to extract with. Stores a pending analysis; its Impex run starts once this commits and the parse is complete.
 */
final class SuggestSchemaAction extends Action
{
    protected function handle(ParseModel $parse, SuggestSchemaData $data = new SuggestSchemaData): AnalysisModel
    {
        $announced = [$parse, AnalysisKind::Schema];

        AnalysisRequestingActionEvent::dispatch(...$announced);

        try {
            $result = DB::transaction(fn (): AnalysisModel => $this->perform($parse, $data));
        } catch (Throwable $exception) {
            AnalysisRequestingFailedActionEvent::dispatch($exception, ...$announced);

            throw $exception;
        }

        AnalysisRequestedActionEvent::dispatch($result);

        return $result;
    }

    private function perform(ParseModel $parse, SuggestSchemaData $data): AnalysisModel
    {
        if ($parse->status === ParseStatus::Failed) {
            throw ValidationException::withMessages(['parse' => 'That parse failed, so there is nothing to analyse. Parse the document again.']);
        }

        return AnalysisModel::query()->create([
            'parse_id' => $parse->id,
            'kind' => AnalysisKind::Schema,
            'status' => AnalysisStatus::Pending,
            'input' => $data->toArray(),
        ])->setRelation('parse', $parse);
    }
}
