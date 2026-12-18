<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Parse;

use Illuminate\Contracts\Events\Dispatcher;
use RefactorCircus\Cortex\Domains\ConcreteAgent\Services\AgentRegistry;
use RefactorCircus\Impex\Domains\Flow\Services\FlowRegistry;
use RefactorCircus\Impex\Domains\Run\Events\RunFailed;
use RefactorCircus\Keystone\Support\ServiceProvider;
use RefactorCircus\Tarmac\Domains\Parse\Agents\ParserAgent;
use RefactorCircus\Tarmac\Domains\Parse\Contracts\DataAutomationClient;
use RefactorCircus\Tarmac\Domains\Parse\Contracts\LandingAiClient;
use RefactorCircus\Tarmac\Domains\Parse\Contracts\TextractClient;
use RefactorCircus\Tarmac\Domains\Parse\Events\ParseRequestedActionEvent;
use RefactorCircus\Tarmac\Domains\Parse\Flows\ParseDocumentFlow;
use RefactorCircus\Tarmac\Domains\Parse\Listeners\FailParse;
use RefactorCircus\Tarmac\Domains\Parse\Listeners\StartParse;
use RefactorCircus\Tarmac\Domains\Parse\Services\AwsDataAutomationClient;
use RefactorCircus\Tarmac\Domains\Parse\Services\AwsTextractClient;
use RefactorCircus\Tarmac\Domains\Parse\Services\HttpLandingAiClient;
use RefactorCircus\Tarmac\Domains\Parse\Services\Parsers;
use RefactorCircus\Tarmac\Support\FlowRunner;

/**
 * Parses: the parsers, the parser agent, and the Impex flow that runs one.
 */
class ParseServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // One registry for the process: what `extend()` adds must still be
        // there when a run resolves the parser.
        $this->app->singleton(Parsers::class);

        $this->app->bind(TextractClient::class, AwsTextractClient::class);
        $this->app->bind(DataAutomationClient::class, AwsDataAutomationClient::class);
        $this->app->bind(LandingAiClient::class, HttpLandingAiClient::class);

        $this->app->afterResolving(FlowRegistry::class, function (FlowRegistry $flows): void {
            if (! $flows->has(FlowRunner::PARSE)) {
                $flows->register(FlowRunner::PARSE, ParseDocumentFlow::class);
            }
        });

        // Registered by name so Cortex lists the agent and serves its prompt
        // overrides, whichever provider registers first. Off, the agent runs
        // with the prompt it declares.
        $this->app->afterResolving(AgentRegistry::class, function (AgentRegistry $agents): void {
            if ($this->package()->flag('cortex.enabled', true) && ! $agents->has(ParserAgent::NAME)) {
                $agents->register(ParserAgent::NAME, ParserAgent::class);
            }
        });
    }

    public function boot(): void
    {
        $this->loadApiRoutesFrom(__DIR__.'/routes.php');

        $events = $this->app->make(Dispatcher::class);

        $events->listen(ParseRequestedActionEvent::class, StartParse::class);
        $events->listen(RunFailed::class, FailParse::class);
    }
}
