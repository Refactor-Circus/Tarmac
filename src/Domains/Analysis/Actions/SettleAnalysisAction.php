<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Analysis\Actions;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RefactorCircus\Keystone\Actions\Action;
use RefactorCircus\Tarmac\Domains\Analysis\Enums\AnalysisStatus;
use RefactorCircus\Tarmac\Domains\Analysis\Events\AnalysisSettledActionEvent;
use RefactorCircus\Tarmac\Domains\Analysis\Events\AnalysisSettlingActionEvent;
use RefactorCircus\Tarmac\Domains\Analysis\Events\AnalysisSettlingFailedActionEvent;
use RefactorCircus\Tarmac\Domains\Analysis\Models\AnalysisModel;
use RefactorCircus\Tarmac\Domains\Analysis\Support\AnalysisResult;
use Throwable;

/**
 * Move an analysis on: to running when its analyzer starts, then to completed, with what it worked out, or failed. A settled analysis never changes again.
 */
final class SettleAnalysisAction extends Action
{
    protected function handle(AnalysisModel $analysis, AnalysisStatus $status, ?AnalysisResult $result = null, ?string $failure = null): AnalysisModel
    {
        AnalysisSettlingActionEvent::dispatch($analysis, $status);

        try {
            $settled = DB::transaction(fn (): AnalysisModel => $this->perform($analysis, $status, $result, $failure));
        } catch (Throwable $exception) {
            AnalysisSettlingFailedActionEvent::dispatch($exception, $analysis, $status);

            throw $exception;
        }

        AnalysisSettledActionEvent::dispatch($settled);

        return $settled;
    }

    private function perform(AnalysisModel $analysis, AnalysisStatus $status, ?AnalysisResult $result, ?string $failure): AnalysisModel
    {
        $current = AnalysisModel::query()->whereKey($analysis->getKey())->lockForUpdate()->firstOrFail();

        if ($current->status->settled()) {
            return $current;
        }

        $current->status = $status;
        $current->failure = $status === AnalysisStatus::Failed ? $failure : null;

        if ($status === AnalysisStatus::Completed && $result !== null) {
            $current->result = $result->result;
            $current->needs_review = $result->needsReview;
            $current->usage = $result->usage === [] ? null : $result->usage;
        }

        if ($status->settled()) {
            $current->finished_at = Carbon::now();
        }

        $current->save();

        return $current;
    }
}
