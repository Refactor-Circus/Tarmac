<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Tests;

use Orchestra\Testbench\TestCase as Orchestra;
use RefactorCircus\Tarmac\TarmacServiceProvider;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [
            TarmacServiceProvider::class,
        ];
    }
}
