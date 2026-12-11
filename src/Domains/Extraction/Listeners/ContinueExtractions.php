<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Extraction\Listeners;

use RefactorCircus\Tarmac\Domains\Extraction\Actions\SettleExtractionAction;
use RefactorCircus\Tarmac\Domains\Extraction\Enums\ExtractionStatus;
use RefactorCircus\Tarmac\Domains\Extraction\Models\ExtractionModel;
use RefactorCircus\Tarmac\Domains\Parse\Enums\ParseStatus;
use RefactorCircus\Tarmac\Domains\Parse\Events\ParseSettledActionEvent;
use RefactorCircus\Tarmac\Support\FlowRunner;

/**
 * When a parse settles, moves on the extractions that were waiting for it:
 * starts their runs when it completed, fails them when it failed.
 */
final class ContinueExtractions
{
    public function __construct(
        private readonly FlowRunner $flows,
        private readonly SettleExtractionAction $settle,
    ) {}

    public function handle(ParseSettledActionEvent $event): void
    {
        $parse = $event->parse;

        if (! $parse->status->settled()) {
            return;
        }

        $waiting = ExtractionModel::query()->where('parse_id', $parse->id)->where('status', ExtractionStatus::Pending)->orderBy('id')->get();

        foreach ($waiting as $extraction) {
            if ($parse->status === ParseStatus::Completed) {
                $this->flows->start(FlowRunner::EXTRACT, $extraction->uuid);
            } else {
                $this->settle->execute($extraction, ExtractionStatus::Failed, failure: 'Its parse failed: '.($parse->failure ?? 'no reason was given.'));
            }
        }
    }
}
