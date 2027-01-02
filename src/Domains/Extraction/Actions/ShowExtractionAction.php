<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Extraction\Actions;

use RefactorCircus\Keystone\Actions\Action;
use RefactorCircus\Tarmac\Domains\Extraction\Events\ExtractionShowingActionEvent;
use RefactorCircus\Tarmac\Domains\Extraction\Events\ExtractionShowingFailedActionEvent;
use RefactorCircus\Tarmac\Domains\Extraction\Events\ExtractionShownActionEvent;
use RefactorCircus\Tarmac\Domains\Extraction\Models\ExtractionModel;
use Throwable;

/**
 * Show an extraction.
 */
final class ShowExtractionAction extends Action
{
    protected function handle(ExtractionModel $extraction): ExtractionModel
    {
        ExtractionShowingActionEvent::dispatch($extraction);

        try {
            $result = $this->perform($extraction);
        } catch (Throwable $exception) {
            ExtractionShowingFailedActionEvent::dispatch($exception, $extraction);

            throw $exception;
        }

        ExtractionShownActionEvent::dispatch($extraction);

        return $result;
    }

    private function perform(ExtractionModel $extraction): ExtractionModel
    {
        return $extraction->load('parse');
    }
}
