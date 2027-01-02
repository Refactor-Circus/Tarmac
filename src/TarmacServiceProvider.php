<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use RefactorCircus\Keen\Facades\Keen;
use RefactorCircus\Keystone\Auth\Authorizer;
use RefactorCircus\Keystone\Authorization\Abilities;
use RefactorCircus\Keystone\Packages\Package;
use RefactorCircus\Keystone\Support\PackageServiceProvider;
use RefactorCircus\Tarmac\Domains\DomainServiceProvider;
use RefactorCircus\Tarmac\Mcp\TarmacServer;
use RefactorCircus\Tarmac\Support\Authorization\TarmacAbilities;

class TarmacServiceProvider extends PackageServiceProvider
{
    protected function definition(): Package
    {
        return Package::make('tarmac', __NAMESPACE__)
            ->label('Tarmac')
            ->server(TarmacServer::class)
            ->feature('api', config: 'routes.enabled', default: true)
            ->feature('mcp', config: 'mcp.web.enabled', default: true)
            ->feature('history.api', config: 'keen.history.routes', default: false, strict: true)
            ->feature('history.mcp', config: 'keen.history.mcp', default: false, strict: true)
            ->feature('cortex', config: 'cortex.enabled', default: true, everyone: true)
            ->feature('keen', config: 'audit.enabled', default: true, everyone: true)
            ->feature('spotlight', config: 'spotlight.enabled', default: true);
    }

    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/tarmac.php', 'tarmac');

        $this->registerPackage();

        $this->app->singleton(Tarmac::class);

        $this->app->register(DomainServiceProvider::class);
    }

    public function boot(): void
    {
        TarmacAbilities::define($this->app->make(Abilities::class));

        $this->registerPolicies();
        $this->registerNotFoundResponses();
        $this->registerMcpServer();

        // Tarmac serves its history through Keen (the route here, the tool in
        // TarmacServer), each behind its `tarmac.keen.history.*` flag, and
        // decides who reads it.
        $this->loadApiRoutesFrom(fn () => Keen::historyRoutes('tarmac'));
        $this->registerHistoryRule();

        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->publishes([
            __DIR__.'/../config/tarmac.php' => config_path('tarmac.php'),
        ], ['tarmac', 'tarmac-config']);

        $this->publishesMigrations([
            __DIR__.'/../database/migrations' => database_path('migrations'),
        ], ['tarmac', 'tarmac-migrations']);
    }

    /**
     * Who may read Tarmac's history, served through Keen. Guests are refused.
     * The whole history needs `tarmac.audit.view`; one record's history
     * needs `view` on it (`viewAny` on its class once it is gone). With
     * `tarmac.authorization.enabled` off every signed-in user may read it.
     */
    private function registerHistoryRule(): void
    {
        Keen::authorizeHistory('tarmac', function (?Authenticatable $user, Model|string|null $subject): bool {
            if ($user === null) {
                return false;
            }

            $authorizer = Authorizer::for($this->package());

            if (! $authorizer->enabled()) {
                return true;
            }

            if ($subject === null) {
                return $authorizer->allows($user, TarmacAbilities::name('view_audit'));
            }

            return Gate::forUser($user)->allows($subject instanceof Model ? 'view' : 'viewAny', $subject);
        });
    }
}
