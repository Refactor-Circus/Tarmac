<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Parse\Policies;

use Illuminate\Database\Eloquent\Model;
use RefactorCircus\Tarmac\Domains\Parse\Models\BlockModel;
use RefactorCircus\Tarmac\Support\Policies\Policy;

/**
 * A block is its parse's: it is read by whoever may read the parse, and
 * only a parser writes one.
 */
class BlockPolicy extends Policy
{
    public function viewAny(Model $user): bool
    {
        return true;
    }

    public function view(Model $user, BlockModel $block): bool
    {
        return $this->allowsOnParent($user, 'view', $block->parse);
    }

    public function create(Model $user): bool
    {
        return false;
    }

    public function update(Model $user, BlockModel $block): bool
    {
        return false;
    }

    public function delete(Model $user, BlockModel $block): bool
    {
        return false;
    }
}
