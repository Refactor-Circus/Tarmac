<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Analysis\Listeners;

use RefactorCircus\Tarmac\Domains\Analysis\Events\AnalysisRequestedActionEvent;
use RefactorCircus\Tarmac\Domains\Parse\Enums\ParseStatus;
use RefactorCircus\Tarmac\Support\FlowRunner;

/**
 * Starts an analysis's Impex run once asking for it has committed, when
 * its parse is already complete. One asked for earlier waits for its parse
 * (`ContinueAnalyses`).
 */
final class StartAnalysis
{
    public function __construct(
        private readonly FlowRunner $flows,
    ) {}

    public function handle(AnalysisRequestedActionEvent $event): void
    {
        if ($event->analysis->parse->refresh()->status === ParseStatus::Completed) {
            $this->flows->start(FlowRunner::ANALYZE, $event->analysis->uuid);
        }
    }
}
