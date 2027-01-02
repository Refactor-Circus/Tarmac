<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Document\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use RefactorCircus\Tarmac\Domains\Document\Data\AdoptDocumentData;
use Throwable;

/**
 * `AdoptDocumentAction` threw after it announced
 * `DocumentAdoptingActionEvent`. Carries what that event does, plus the
 * exception, which still reaches the caller.
 */
final class DocumentAdoptingFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public AdoptDocumentData $data,
    ) {}
}
