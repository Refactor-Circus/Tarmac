<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Analysis\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Contracts\ReadActionEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use RefactorCircus\Tarmac\Domains\Parse\Models\ParseModel;
use Throwable;

/**
 * `ListAnalysesAction` threw after it announced
 * `AnalysesListingActionEvent`. Carries what that event does, plus the
 * exception, which still reaches the caller.
 */
final class AnalysesListingFailedActionEvent implements ActionFailedEvent, ReadActionEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public ParseModel $parse,
    ) {}
}
