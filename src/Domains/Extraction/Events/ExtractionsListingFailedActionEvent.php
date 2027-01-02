<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Extraction\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Contracts\ReadActionEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use RefactorCircus\Tarmac\Domains\Parse\Models\ParseModel;
use Throwable;

/**
 * `ListExtractionsAction` threw after it announced
 * `ExtractionsListingActionEvent`. Carries what that event does, plus the
 * exception, which still reaches the caller.
 */
final class ExtractionsListingFailedActionEvent implements ActionFailedEvent, ReadActionEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public ParseModel $parse,
    ) {}
}
