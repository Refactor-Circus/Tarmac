<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Parse\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ActionStartingEvent;
use RefactorCircus\Tarmac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Tarmac\Domains\Parse\Data\ParseDocumentData;

final class ParseRequestingActionEvent implements ActionStartingEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public DocumentModel $document,
        public ParseDocumentData $data,
    ) {}
}
