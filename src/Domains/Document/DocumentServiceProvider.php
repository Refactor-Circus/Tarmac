<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Document;

use RefactorCircus\Keystone\Support\ServiceProvider;

/**
 * Uploaded documents and the disk they are kept on.
 */
class DocumentServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        $this->loadApiRoutesFrom(__DIR__.'/routes.php');
    }
}
