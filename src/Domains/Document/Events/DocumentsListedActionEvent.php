<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Document\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ActionFinishedEvent;
use RefactorCircus\Keystone\Contracts\ReadActionEvent;
use RefactorCircus\Tarmac\Domains\Document\Data\ListDocumentsData;

final class DocumentsListedActionEvent implements ActionFinishedEvent, ReadActionEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public ListDocumentsData $data,
    ) {}
}
