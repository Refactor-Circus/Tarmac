<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Analysis\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keen\Contracts\UnauditedActionEvent;
use RefactorCircus\Keystone\Contracts\ActionStartingEvent;
use RefactorCircus\Tarmac\Domains\Analysis\Enums\AnalysisStatus;
use RefactorCircus\Tarmac\Domains\Analysis\Models\AnalysisModel;

final class AnalysisSettlingActionEvent implements ActionStartingEvent, UnauditedActionEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public AnalysisModel $analysis,
        public AnalysisStatus $status,
    ) {}
}
