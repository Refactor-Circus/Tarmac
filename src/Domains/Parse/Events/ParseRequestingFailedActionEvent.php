<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Parse\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use RefactorCircus\Tarmac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Tarmac\Domains\Parse\Data\ParseDocumentData;
use Throwable;

/**
 * `ParseDocumentAction` threw after it announced
 * `ParseRequestingActionEvent`. Carries what that event does, plus the
 * exception, which still reaches the caller.
 */
final class ParseRequestingFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public DocumentModel $document,
        public ParseDocumentData $data,
    ) {}
}
