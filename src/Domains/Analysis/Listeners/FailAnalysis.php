<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Analysis\Listeners;

use RefactorCircus\Impex\Domains\Run\Events\RunFailed;
use RefactorCircus\Tarmac\Domains\Analysis\Actions\SettleAnalysisAction;
use RefactorCircus\Tarmac\Domains\Analysis\Enums\AnalysisStatus;
use RefactorCircus\Tarmac\Domains\Analysis\Models\AnalysisModel;
use RefactorCircus\Tarmac\Support\FlowRunner;

/**
 * Marks an analysis failed when its Impex run fails, with what the run
 * failed of.
 */
final class FailAnalysis
{
    public function __construct(
        private readonly FlowRunner $flows,
        private readonly SettleAnalysisAction $settle,
    ) {}

    public function handle(RunFailed $event): void
    {
        $failure = $this->flows->failure($event->runId, FlowRunner::ANALYZE);
        $analysis = $failure === null ? null : AnalysisModel::query()->where('uuid', $failure['id'])->first();

        if ($failure !== null && $analysis !== null) {
            $this->settle->execute($analysis, AnalysisStatus::Failed, failure: $failure['message']);
        }
    }
}
