<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @see \RefactorCircus\Tarmac\Tarmac
 */
class Tarmac extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \RefactorCircus\Tarmac\Tarmac::class;
    }
}
