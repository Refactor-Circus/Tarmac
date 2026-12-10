<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac;

use Illuminate\Support\ServiceProvider;
use RefactorCircus\Tarmac\Console\Commands\TarmacCommand;

class TarmacServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/tarmac.php', 'tarmac');

        $this->app->singleton(Tarmac::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../routes/tarmac.php');

        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->publishes([
            __DIR__.'/../config/tarmac.php' => config_path('tarmac.php'),
        ], ['tarmac', 'tarmac-config']);

        $this->publishesMigrations([
            __DIR__.'/../database/migrations' => database_path('migrations'),
        ], ['tarmac', 'tarmac-migrations']);

        $this->commands([
            TarmacCommand::class,
        ]);
    }
}
