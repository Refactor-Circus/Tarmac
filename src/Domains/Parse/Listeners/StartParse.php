<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Parse\Listeners;

use RefactorCircus\Tarmac\Domains\Parse\Events\ParseRequestedActionEvent;
use RefactorCircus\Tarmac\Support\FlowRunner;

/**
 * Starts a parse's Impex run once asking for it has committed.
 */
final class StartParse
{
    public function __construct(
        private readonly FlowRunner $flows,
    ) {}

    public function handle(ParseRequestedActionEvent $event): void
    {
        $this->flows->start(FlowRunner::PARSE, $event->parse->uuid);
    }
}
