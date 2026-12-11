<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains;

use Illuminate\Support\ServiceProvider;
use RefactorCircus\Tarmac\Domains\Analysis\AnalysisServiceProvider;
use RefactorCircus\Tarmac\Domains\Document\DocumentServiceProvider;
use RefactorCircus\Tarmac\Domains\Extraction\ExtractionServiceProvider;
use RefactorCircus\Tarmac\Domains\Parse\ParseServiceProvider;

/**
 * Registers every domain module's service provider.
 */
class DomainServiceProvider extends ServiceProvider
{
    /**
     * @var list<class-string<ServiceProvider>>
     */
    private const array PROVIDERS = [
        DocumentServiceProvider::class,
        ParseServiceProvider::class,
        ExtractionServiceProvider::class,
        AnalysisServiceProvider::class,
    ];

    public function register(): void
    {
        foreach (self::PROVIDERS as $provider) {
            $this->app->register($provider);
        }
    }
}
