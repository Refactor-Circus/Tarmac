<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Parse\Policies;

use Illuminate\Database\Eloquent\Model;
use RefactorCircus\Tarmac\Domains\Parse\Models\ParseModel;
use RefactorCircus\Tarmac\Support\Policies\Policy;

/**
 * A parse is its document's: whoever may read or process the document may
 * read or extract from the parse.
 */
class ParsePolicy extends Policy
{
    public function viewAny(Model $user): bool
    {
        return true;
    }

    public function view(Model $user, ParseModel $parse): bool
    {
        return $this->allowsOnParent($user, 'view', $parse->document);
    }

    public function create(Model $user): bool
    {
        return $this->holds($user, 'process');
    }

    public function update(Model $user, ParseModel $parse): bool
    {
        return $this->allowsOnParent($user, 'update', $parse->document);
    }

    public function delete(Model $user, ParseModel $parse): bool
    {
        return $this->allowsOnParent($user, 'delete', $parse->document);
    }
}
