<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Parse\Listeners;

use RefactorCircus\Impex\Domains\Run\Events\RunFailed;
use RefactorCircus\Tarmac\Domains\Parse\Actions\SettleParseAction;
use RefactorCircus\Tarmac\Domains\Parse\Enums\ParseStatus;
use RefactorCircus\Tarmac\Domains\Parse\Models\ParseModel;
use RefactorCircus\Tarmac\Support\FlowRunner;

/**
 * Marks a parse failed when its Impex run fails, with what the run failed of.
 */
final class FailParse
{
    public function __construct(
        private readonly FlowRunner $flows,
        private readonly SettleParseAction $settle,
    ) {}

    public function handle(RunFailed $event): void
    {
        $failure = $this->flows->failure($event->runId, FlowRunner::PARSE);
        $parse = $failure === null ? null : ParseModel::query()->where('uuid', $failure['id'])->first();

        if ($failure !== null && $parse !== null) {
            $this->settle->execute($parse, ParseStatus::Failed, failure: $failure['message']);
        }
    }
}
