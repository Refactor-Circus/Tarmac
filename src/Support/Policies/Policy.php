<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Support\Policies;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use RefactorCircus\Keystone\Policies\Policy as KeystonePolicy;
use RefactorCircus\Tarmac\Support\Authorization\TarmacAbilities;

/**
 * Shared checks of Tarmac's bundled policies: each asks a Tarmac ability (by
 * the name in `tarmac.abilities`) of the bound `Permissions`.
 */
abstract class Policy extends KeystonePolicy
{
    /**
     * Whether the user holds the ability configured under
     * `tarmac.abilities.{key}`. A user model that is not `Authenticatable`
     * holds none.
     */
    protected function holds(Model $user, string $key): bool
    {
        return $user instanceof Authenticatable && $this->allowsAbility($user, TarmacAbilities::name($key));
    }

    /**
     * Whether the user may do something to the record a child belongs to:
     * a parse's document, an extraction's parse.
     */
    protected function allowsOnParent(Model $user, string $ability, Model $parent): bool
    {
        return $user instanceof Authenticatable && $this->allowsOn($user, $ability, $parent);
    }
}
