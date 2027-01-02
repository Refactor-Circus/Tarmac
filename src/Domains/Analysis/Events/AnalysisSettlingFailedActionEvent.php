<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Analysis\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keen\Contracts\UnauditedActionEvent;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use RefactorCircus\Tarmac\Domains\Analysis\Enums\AnalysisStatus;
use RefactorCircus\Tarmac\Domains\Analysis\Models\AnalysisModel;
use Throwable;

/**
 * `SettleAnalysisAction` threw after it announced
 * `AnalysisSettlingActionEvent`. Carries what that event does, plus the
 * exception, which still reaches the caller.
 */
final class AnalysisSettlingFailedActionEvent implements ActionFailedEvent, UnauditedActionEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public AnalysisModel $analysis,
        public AnalysisStatus $status,
    ) {}
}
