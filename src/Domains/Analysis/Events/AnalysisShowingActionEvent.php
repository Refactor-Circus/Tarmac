<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Analysis\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ActionStartingEvent;
use RefactorCircus\Keystone\Contracts\ReadActionEvent;
use RefactorCircus\Tarmac\Domains\Analysis\Models\AnalysisModel;

final class AnalysisShowingActionEvent implements ActionStartingEvent, ReadActionEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public AnalysisModel $analysis,
    ) {}
}
