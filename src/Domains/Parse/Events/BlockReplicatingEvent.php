<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Parse\Events;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ModelLifecycleEvent;
use RefactorCircus\Tarmac\Domains\Parse\Models\BlockModel;

/**
 * The BlockModel `replicating` Eloquent event.
 */
final class BlockReplicatingEvent implements ModelLifecycleEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(public BlockModel $block) {}

    public function model(): Model
    {
        return $this->block;
    }

    public function hook(): string
    {
        return 'replicating';
    }
}
