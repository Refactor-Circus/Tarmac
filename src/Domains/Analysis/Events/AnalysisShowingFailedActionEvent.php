<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Analysis\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Contracts\ReadActionEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use RefactorCircus\Tarmac\Domains\Analysis\Models\AnalysisModel;
use Throwable;

/**
 * `ShowAnalysisAction` threw after it announced
 * `AnalysisShowingActionEvent`. Carries what that event does, plus the
 * exception, which still reaches the caller.
 */
final class AnalysisShowingFailedActionEvent implements ActionFailedEvent, ReadActionEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public AnalysisModel $analysis,
    ) {}
}
