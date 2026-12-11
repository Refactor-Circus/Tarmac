<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Extraction\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ActionStartingEvent;
use RefactorCircus\Tarmac\Domains\Extraction\Data\ExtractFieldsData;
use RefactorCircus\Tarmac\Domains\Parse\Models\ParseModel;

final class ExtractionRequestingActionEvent implements ActionStartingEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public ParseModel $parse,
        public ExtractFieldsData $data,
    ) {}
}
