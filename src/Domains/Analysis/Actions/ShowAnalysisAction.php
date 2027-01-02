<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Analysis\Actions;

use RefactorCircus\Keystone\Actions\Action;
use RefactorCircus\Tarmac\Domains\Analysis\Events\AnalysisShowingActionEvent;
use RefactorCircus\Tarmac\Domains\Analysis\Events\AnalysisShowingFailedActionEvent;
use RefactorCircus\Tarmac\Domains\Analysis\Events\AnalysisShownActionEvent;
use RefactorCircus\Tarmac\Domains\Analysis\Models\AnalysisModel;
use Throwable;

/**
 * Show an analysis.
 */
final class ShowAnalysisAction extends Action
{
    protected function handle(AnalysisModel $analysis): AnalysisModel
    {
        AnalysisShowingActionEvent::dispatch($analysis);

        try {
            $result = $this->perform($analysis);
        } catch (Throwable $exception) {
            AnalysisShowingFailedActionEvent::dispatch($exception, $analysis);

            throw $exception;
        }

        AnalysisShownActionEvent::dispatch($analysis);

        return $result;
    }

    private function perform(AnalysisModel $analysis): AnalysisModel
    {
        return $analysis->load('parse');
    }
}
