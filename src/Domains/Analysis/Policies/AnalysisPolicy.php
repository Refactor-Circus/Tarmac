<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Analysis\Policies;

use Illuminate\Database\Eloquent\Model;
use RefactorCircus\Tarmac\Domains\Analysis\Models\AnalysisModel;
use RefactorCircus\Tarmac\Support\Policies\Policy;

/**
 * An analysis is its parse's, and so its document's: whoever may read the
 * document may read what was worked out about it.
 */
class AnalysisPolicy extends Policy
{
    public function viewAny(Model $user): bool
    {
        return true;
    }

    public function view(Model $user, AnalysisModel $analysis): bool
    {
        return $this->allowsOnParent($user, 'view', $analysis->parse);
    }

    public function create(Model $user): bool
    {
        return $this->holds($user, 'process');
    }

    public function update(Model $user, AnalysisModel $analysis): bool
    {
        return $this->allowsOnParent($user, 'update', $analysis->parse);
    }

    public function delete(Model $user, AnalysisModel $analysis): bool
    {
        return $this->allowsOnParent($user, 'delete', $analysis->parse);
    }
}
