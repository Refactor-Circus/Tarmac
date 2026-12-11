<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Extraction\Policies;

use Illuminate\Database\Eloquent\Model;
use RefactorCircus\Tarmac\Domains\Extraction\Models\ExtractionModel;
use RefactorCircus\Tarmac\Support\Policies\Policy;

/**
 * An extraction is its parse's, and so its document's: whoever may read
 * the document may read what was extracted from it.
 */
class ExtractionPolicy extends Policy
{
    public function viewAny(Model $user): bool
    {
        return true;
    }

    public function view(Model $user, ExtractionModel $extraction): bool
    {
        return $this->allowsOnParent($user, 'view', $extraction->parse);
    }

    public function create(Model $user): bool
    {
        return $this->holds($user, 'process');
    }

    public function update(Model $user, ExtractionModel $extraction): bool
    {
        return $this->allowsOnParent($user, 'update', $extraction->parse);
    }

    public function delete(Model $user, ExtractionModel $extraction): bool
    {
        return $this->allowsOnParent($user, 'delete', $extraction->parse);
    }
}
