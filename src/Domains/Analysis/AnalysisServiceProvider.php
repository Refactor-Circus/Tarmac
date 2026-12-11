<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Analysis;

use Illuminate\Contracts\Events\Dispatcher;
use RefactorCircus\Cortex\Domains\ConcreteAgent\Services\AgentRegistry;
use RefactorCircus\Impex\Domains\Flow\Services\FlowRegistry;
use RefactorCircus\Impex\Domains\Run\Events\RunFailed;
use RefactorCircus\Keystone\Support\ServiceProvider;
use RefactorCircus\Tarmac\Domains\Analysis\Agents\OutlinerAgent;
use RefactorCircus\Tarmac\Domains\Analysis\Agents\SchemaAgent;
use RefactorCircus\Tarmac\Domains\Analysis\Agents\SplitterAgent;
use RefactorCircus\Tarmac\Domains\Analysis\Events\AnalysisRequestedActionEvent;
use RefactorCircus\Tarmac\Domains\Analysis\Flows\AnalyzeParseFlow;
use RefactorCircus\Tarmac\Domains\Analysis\Listeners\ContinueAnalyses;
use RefactorCircus\Tarmac\Domains\Analysis\Listeners\FailAnalysis;
use RefactorCircus\Tarmac\Domains\Analysis\Listeners\StartAnalysis;
use RefactorCircus\Tarmac\Domains\Analysis\Services\Analyzers;
use RefactorCircus\Tarmac\Domains\Parse\Events\ParseSettledActionEvent;
use RefactorCircus\Tarmac\Support\FlowRunner;

/**
 * Analyses of a whole parse: splitting it into documents, outlining it,
 * and proposing a schema for it, each with its own agent, run as one
 * Impex flow.
 */
class AnalysisServiceProvider extends ServiceProvider
{
    /**
     * @var array<string, class-string>
     */
    private const array AGENTS = [
        SplitterAgent::NAME => SplitterAgent::class,
        OutlinerAgent::NAME => OutlinerAgent::class,
        SchemaAgent::NAME => SchemaAgent::class,
    ];

    public function register(): void
    {
        // One registry for the process: what `extend()` adds must still be
        // there when a run resolves the analyzer.
        $this->app->singleton(Analyzers::class);

        $this->app->afterResolving(FlowRegistry::class, function (FlowRegistry $flows): void {
            if (! $flows->has(FlowRunner::ANALYZE)) {
                $flows->register(FlowRunner::ANALYZE, AnalyzeParseFlow::class);
            }
        });

        // Registered by name so Cortex lists the agents and serves their
        // prompt overrides, whichever provider registers first. Off, they
        // run with the prompts they declare.
        $this->app->afterResolving(AgentRegistry::class, function (AgentRegistry $agents): void {
            foreach (self::AGENTS as $name => $agent) {
                if ($this->package()->flag('cortex.enabled', true) && ! $agents->has($name)) {
                    $agents->register($name, $agent);
                }
            }
        });
    }

    public function boot(): void
    {
        $this->loadApiRoutesFrom(__DIR__.'/routes.php');

        $events = $this->app->make(Dispatcher::class);

        $events->listen(AnalysisRequestedActionEvent::class, StartAnalysis::class);
        $events->listen(ParseSettledActionEvent::class, ContinueAnalyses::class);
        $events->listen(RunFailed::class, FailAnalysis::class);
    }
}
