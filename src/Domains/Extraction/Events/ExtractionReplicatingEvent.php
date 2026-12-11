<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Extraction\Events;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ModelLifecycleEvent;
use RefactorCircus\Tarmac\Domains\Extraction\Models\ExtractionModel;

/**
 * The ExtractionModel `replicating` Eloquent event.
 */
final class ExtractionReplicatingEvent implements ModelLifecycleEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(public ExtractionModel $extraction) {}

    public function model(): Model
    {
        return $this->extraction;
    }

    public function hook(): string
    {
        return 'replicating';
    }
}
