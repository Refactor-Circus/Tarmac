<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Extraction\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ActionFinishedEvent;
use RefactorCircus\Keystone\Contracts\ReadActionEvent;
use RefactorCircus\Tarmac\Domains\Extraction\Models\ExtractionModel;

final class ExtractionShownActionEvent implements ActionFinishedEvent, ReadActionEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public ExtractionModel $extraction,
    ) {}
}
