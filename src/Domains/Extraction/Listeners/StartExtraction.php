<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Extraction\Listeners;

use RefactorCircus\Tarmac\Domains\Extraction\Events\ExtractionRequestedActionEvent;
use RefactorCircus\Tarmac\Domains\Parse\Enums\ParseStatus;
use RefactorCircus\Tarmac\Support\FlowRunner;

/**
 * Starts an extraction's Impex run once asking for it has committed, when
 * its parse is already complete. One asked for earlier waits for its parse
 * (`ContinueExtractions`).
 */
final class StartExtraction
{
    public function __construct(
        private readonly FlowRunner $flows,
    ) {}

    public function handle(ExtractionRequestedActionEvent $event): void
    {
        if ($event->extraction->parse->refresh()->status === ParseStatus::Completed) {
            $this->flows->start(FlowRunner::EXTRACT, $event->extraction->uuid);
        }
    }
}
