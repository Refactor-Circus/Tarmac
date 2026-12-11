<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Analysis\Listeners;

use RefactorCircus\Tarmac\Domains\Analysis\Actions\SettleAnalysisAction;
use RefactorCircus\Tarmac\Domains\Analysis\Enums\AnalysisStatus;
use RefactorCircus\Tarmac\Domains\Analysis\Models\AnalysisModel;
use RefactorCircus\Tarmac\Domains\Parse\Enums\ParseStatus;
use RefactorCircus\Tarmac\Domains\Parse\Events\ParseSettledActionEvent;
use RefactorCircus\Tarmac\Support\FlowRunner;

/**
 * When a parse settles, moves on the analyses that were waiting for it:
 * starts their runs when it completed, fails them when it failed.
 */
final class ContinueAnalyses
{
    public function __construct(
        private readonly FlowRunner $flows,
        private readonly SettleAnalysisAction $settle,
    ) {}

    public function handle(ParseSettledActionEvent $event): void
    {
        $parse = $event->parse;

        if (! $parse->status->settled()) {
            return;
        }

        $waiting = AnalysisModel::query()->where('parse_id', $parse->id)->where('status', AnalysisStatus::Pending)->orderBy('id')->get();

        foreach ($waiting as $analysis) {
            if ($parse->status === ParseStatus::Completed) {
                $this->flows->start(FlowRunner::ANALYZE, $analysis->uuid);
            } else {
                $this->settle->execute($analysis, AnalysisStatus::Failed, failure: 'Its parse failed: '.($parse->failure ?? 'no reason was given.'));
            }
        }
    }
}
