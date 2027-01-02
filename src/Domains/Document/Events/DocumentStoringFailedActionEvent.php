<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Document\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use RefactorCircus\Tarmac\Domains\Document\Data\StoreDocumentData;
use Throwable;

/**
 * `StoreDocumentAction` threw after it announced
 * `DocumentStoringActionEvent`. Carries what that event does, plus the
 * exception, which still reaches the caller.
 */
final class DocumentStoringFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public StoreDocumentData $data,
    ) {}
}
