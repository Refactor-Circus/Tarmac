<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Extraction\Listeners;

use RefactorCircus\Impex\Domains\Run\Events\RunFailed;
use RefactorCircus\Tarmac\Domains\Extraction\Actions\SettleExtractionAction;
use RefactorCircus\Tarmac\Domains\Extraction\Enums\ExtractionStatus;
use RefactorCircus\Tarmac\Domains\Extraction\Models\ExtractionModel;
use RefactorCircus\Tarmac\Support\FlowRunner;

/**
 * Marks an extraction failed when its Impex run fails, with what the run
 * failed of.
 */
final class FailExtraction
{
    public function __construct(
        private readonly FlowRunner $flows,
        private readonly SettleExtractionAction $settle,
    ) {}

    public function handle(RunFailed $event): void
    {
        $failure = $this->flows->failure($event->runId, FlowRunner::EXTRACT);
        $extraction = $failure === null ? null : ExtractionModel::query()->where('uuid', $failure['id'])->first();

        if ($failure !== null && $extraction !== null) {
            $this->settle->execute($extraction, ExtractionStatus::Failed, failure: $failure['message']);
        }
    }
}
