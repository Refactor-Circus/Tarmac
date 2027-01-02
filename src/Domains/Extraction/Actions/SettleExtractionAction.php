<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Extraction\Actions;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RefactorCircus\Keystone\Actions\Action;
use RefactorCircus\Tarmac\Domains\Extraction\Enums\ExtractionStatus;
use RefactorCircus\Tarmac\Domains\Extraction\Events\ExtractionSettledActionEvent;
use RefactorCircus\Tarmac\Domains\Extraction\Events\ExtractionSettlingActionEvent;
use RefactorCircus\Tarmac\Domains\Extraction\Events\ExtractionSettlingFailedActionEvent;
use RefactorCircus\Tarmac\Domains\Extraction\Models\ExtractionModel;
use RefactorCircus\Tarmac\Domains\Extraction\Support\Review;
use Throwable;

/**
 * Move an extraction on: to running when its extractor starts, then to completed, with the reviewed fields, or failed. A settled extraction never changes again.
 */
final class SettleExtractionAction extends Action
{
    /**
     * @param  array<string, int>|null  $usage
     */
    protected function handle(ExtractionModel $extraction, ExtractionStatus $status, ?Review $review = null, ?string $failure = null, ?array $usage = null): ExtractionModel
    {
        ExtractionSettlingActionEvent::dispatch($extraction, $status);

        try {
            $result = DB::transaction(fn (): ExtractionModel => $this->perform($extraction, $status, $review, $failure, $usage));
        } catch (Throwable $exception) {
            ExtractionSettlingFailedActionEvent::dispatch($exception, $extraction, $status);

            throw $exception;
        }

        ExtractionSettledActionEvent::dispatch($result);

        return $result;
    }

    /**
     * @param  array<string, int>|null  $usage
     */
    private function perform(ExtractionModel $extraction, ExtractionStatus $status, ?Review $review, ?string $failure, ?array $usage): ExtractionModel
    {
        $current = ExtractionModel::query()->whereKey($extraction->getKey())->lockForUpdate()->firstOrFail();

        if ($current->status->settled()) {
            return $current;
        }

        $current->status = $status;
        $current->failure = $status === ExtractionStatus::Failed ? $failure : null;
        $current->usage = $usage === null || $usage === [] ? $current->usage : $usage;

        if ($status === ExtractionStatus::Completed && $review !== null) {
            $current->result = $review->result;
            $current->fields = $review->fields;
            $current->needs_review = $review->needsReview;
        }

        if ($status->settled()) {
            $current->finished_at = Carbon::now();
        }

        $current->save();

        return $current;
    }
}
