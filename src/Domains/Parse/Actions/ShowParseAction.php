<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Parse\Actions;

use RefactorCircus\Keystone\Actions\Action;
use RefactorCircus\Tarmac\Domains\Parse\Events\ParseShowingActionEvent;
use RefactorCircus\Tarmac\Domains\Parse\Events\ParseShowingFailedActionEvent;
use RefactorCircus\Tarmac\Domains\Parse\Events\ParseShownActionEvent;
use RefactorCircus\Tarmac\Domains\Parse\Models\ParseModel;
use Throwable;

/**
 * Show a parse with its Markdown and its blocks.
 */
final class ShowParseAction extends Action
{
    protected function handle(ParseModel $parse): ParseModel
    {
        ParseShowingActionEvent::dispatch($parse);

        try {
            $result = $this->perform($parse);
        } catch (Throwable $exception) {
            ParseShowingFailedActionEvent::dispatch($exception, $parse);

            throw $exception;
        }

        ParseShownActionEvent::dispatch($parse);

        return $result;
    }

    private function perform(ParseModel $parse): ParseModel
    {
        return $parse->load(['document', 'blocks']);
    }
}
