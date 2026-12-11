<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Analysis\Actions;

use RefactorCircus\Keystone\Actions\Action;
use RefactorCircus\Tarmac\Domains\Analysis\Events\AnalysisShowingActionEvent;
use RefactorCircus\Tarmac\Domains\Analysis\Events\AnalysisShownActionEvent;
use RefactorCircus\Tarmac\Domains\Analysis\Models\AnalysisModel;

/**
 * Show an analysis.
 */
final class ShowAnalysisAction extends Action
{
    protected function handle(AnalysisModel $analysis): AnalysisModel
    {
        AnalysisShowingActionEvent::dispatch($analysis);

        $result = $this->perform($analysis);

        AnalysisShownActionEvent::dispatch($analysis);

        return $result;
    }

    private function perform(AnalysisModel $analysis): AnalysisModel
    {
        return $analysis->load('parse');
    }
}
