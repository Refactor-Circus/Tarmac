<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Parse\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ActionFinishedEvent;
use RefactorCircus\Tarmac\Domains\Parse\Models\ParseModel;

final class ParseRequestedActionEvent implements ActionFinishedEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public ParseModel $parse,
    ) {}
}
