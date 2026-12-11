<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Analysis\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keen\Contracts\UnauditedActionEvent;
use RefactorCircus\Keystone\Contracts\ActionFinishedEvent;
use RefactorCircus\Tarmac\Domains\Analysis\Models\AnalysisModel;

final class AnalysisSettledActionEvent implements ActionFinishedEvent, UnauditedActionEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public AnalysisModel $analysis,
    ) {}
}
