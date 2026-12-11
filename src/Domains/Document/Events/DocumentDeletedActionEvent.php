<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Document\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ActionFinishedEvent;
use RefactorCircus\Tarmac\Domains\Document\Models\DocumentModel;

final class DocumentDeletedActionEvent implements ActionFinishedEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public DocumentModel $document,
    ) {}
}
