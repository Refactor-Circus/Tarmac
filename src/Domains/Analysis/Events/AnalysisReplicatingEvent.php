<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Analysis\Events;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ModelLifecycleEvent;
use RefactorCircus\Tarmac\Domains\Analysis\Models\AnalysisModel;

/**
 * The AnalysisModel `replicating` Eloquent event.
 */
final class AnalysisReplicatingEvent implements ModelLifecycleEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(public AnalysisModel $analysis) {}

    public function model(): Model
    {
        return $this->analysis;
    }

    public function hook(): string
    {
        return 'replicating';
    }
}
