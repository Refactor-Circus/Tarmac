<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Parse\Events;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ModelLifecycleEvent;
use RefactorCircus\Tarmac\Domains\Parse\Models\ParseModel;

/**
 * The ParseModel `replicating` Eloquent event.
 */
final class ParseReplicatingEvent implements ModelLifecycleEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(public ParseModel $parse) {}

    public function model(): Model
    {
        return $this->parse;
    }

    public function hook(): string
    {
        return 'replicating';
    }
}
