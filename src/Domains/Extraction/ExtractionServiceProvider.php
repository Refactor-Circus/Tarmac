<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Extraction;

use Illuminate\Contracts\Events\Dispatcher;
use RefactorCircus\Cortex\Domains\ConcreteAgent\Services\AgentRegistry;
use RefactorCircus\Impex\Domains\Flow\Services\FlowRegistry;
use RefactorCircus\Impex\Domains\Run\Events\RunFailed;
use RefactorCircus\Keystone\Support\ServiceProvider;
use RefactorCircus\Tarmac\Domains\Extraction\Agents\ExtractorAgent;
use RefactorCircus\Tarmac\Domains\Extraction\Contracts\Extractor;
use RefactorCircus\Tarmac\Domains\Extraction\Events\ExtractionRequestedActionEvent;
use RefactorCircus\Tarmac\Domains\Extraction\Flows\ExtractFieldsFlow;
use RefactorCircus\Tarmac\Domains\Extraction\Listeners\ContinueExtractions;
use RefactorCircus\Tarmac\Domains\Extraction\Listeners\FailExtraction;
use RefactorCircus\Tarmac\Domains\Extraction\Listeners\StartExtraction;
use RefactorCircus\Tarmac\Domains\Extraction\Services\AgentExtractor;
use RefactorCircus\Tarmac\Domains\Parse\Events\ParseSettledActionEvent;
use RefactorCircus\Tarmac\Support\FlowRunner;

/**
 * Extractions: the extractor agent, the review of what it reads, and the
 * Impex flow that runs one.
 */
class ExtractionServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(Extractor::class, AgentExtractor::class);

        $this->app->afterResolving(FlowRegistry::class, function (FlowRegistry $flows): void {
            if (! $flows->has(FlowRunner::EXTRACT)) {
                $flows->register(FlowRunner::EXTRACT, ExtractFieldsFlow::class);
            }
        });

        // Registered by name so Cortex lists the agent and serves its prompt
        // overrides, whichever provider registers first. Off, the agent runs
        // with the prompt it declares.
        $this->app->afterResolving(AgentRegistry::class, function (AgentRegistry $agents): void {
            if ($this->package()->flag('cortex.enabled', true) && ! $agents->has(ExtractorAgent::NAME)) {
                $agents->register(ExtractorAgent::NAME, ExtractorAgent::class);
            }
        });
    }

    public function boot(): void
    {
        $this->loadApiRoutesFrom(__DIR__.'/routes.php');

        $events = $this->app->make(Dispatcher::class);

        $events->listen(ExtractionRequestedActionEvent::class, StartExtraction::class);
        $events->listen(ParseSettledActionEvent::class, ContinueExtractions::class);
        $events->listen(RunFailed::class, FailExtraction::class);
    }
}
