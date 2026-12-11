<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Analysis\Flows\Steps;

use RefactorCircus\Tarmac\Domains\Analysis\Actions\SettleAnalysisAction;
use RefactorCircus\Tarmac\Domains\Analysis\Enums\AnalysisStatus;
use RefactorCircus\Tarmac\Domains\Analysis\Models\AnalysisModel;
use RefactorCircus\Tarmac\Domains\Analysis\Services\Analyzers;

/**
 * The one step of an analysis: mark it running, have the analyzer of its
 * kind work it out of the parse, and store the result.
 */
final class RunAnalysis
{
    public function __construct(
        private readonly Analyzers $analyzers,
        private readonly SettleAnalysisAction $settle,
    ) {}

    public function execute(string $analysis): bool
    {
        $model = AnalysisModel::query()->with('parse.blocks')->where('uuid', $analysis)->first();

        // Deleted with its document while the run was queued: nothing to do.
        if ($model === null || $model->status->settled()) {
            return false;
        }

        /** @var AnalysisModel $model */
        $model = $this->settle->execute($model, AnalysisStatus::Running);

        $this->settle->execute(
            $model,
            AnalysisStatus::Completed,
            $this->analyzers->for($model->kind)->analyze($model->parse, $model->input ?? []),
        );

        return true;
    }
}
