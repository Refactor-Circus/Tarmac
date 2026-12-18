<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use RefactorCircus\Cortex\Domains\ConcreteAgent\Services\AgentRegistry;
use RefactorCircus\Impex\Facades\Impex;
use RefactorCircus\Keystone\Authorization\Abilities;
use RefactorCircus\Keystone\Contracts\ModelLifecycleEvent;
use RefactorCircus\Keystone\Packages\PackageRegistry;
use RefactorCircus\Keystone\Testing\Arch;
use RefactorCircus\Keystone\Testing\ConfigShape;
use RefactorCircus\Tarmac\Domains\Analysis\Enums\AnalysisKind;
use RefactorCircus\Tarmac\Domains\Analysis\Flows\AnalyzeParseFlow;
use RefactorCircus\Tarmac\Domains\Analysis\Models\AnalysisModel;
use RefactorCircus\Tarmac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Tarmac\Domains\Extraction\Agents\ExtractorAgent;
use RefactorCircus\Tarmac\Domains\Extraction\Enums\ExtractionStatus;
use RefactorCircus\Tarmac\Domains\Extraction\Flows\ExtractFieldsFlow;
use RefactorCircus\Tarmac\Domains\Extraction\Models\ExtractionModel;
use RefactorCircus\Tarmac\Domains\Extraction\Support\ExtractedField;
use RefactorCircus\Tarmac\Domains\Parse\Agents\ParserAgent;
use RefactorCircus\Tarmac\Domains\Parse\Flows\ParseDocumentFlow;
use RefactorCircus\Tarmac\Domains\Parse\Models\BlockModel;
use RefactorCircus\Tarmac\Domains\Parse\Models\ParseModel;
use RefactorCircus\Tarmac\Facades\Tarmac;
use RefactorCircus\Tarmac\Support\Authorization\TarmacAbilities;
use RefactorCircus\Tarmac\Support\Tables;
use RefactorCircus\Tarmac\TarmacServiceProvider;
use RefactorCircus\Tarmac\Tests\Concerns\PublishesIntoScratchPaths;

// vendor:publish writes into the host's database/ and config/: a scratch
// copy of each, never Testbench's skeleton, whose migrations the suite's
// other parallel workers run.
uses(RebootsWithConfig::class, PublishesIntoScratchPaths::class);

it('registers with keystone as tarmac', function (): void {
    $package = app(PackageRegistry::class)->get('tarmac');

    expect($package->label)->toBe('Tarmac')
        ->and($package->authorizes())->toBeTrue()
        ->and(app(RefactorCircus\Tarmac\Tarmac::class))->toBe(app(RefactorCircus\Tarmac\Tarmac::class));
});

it('follows the suite config pattern', function (): void {
    ConfigShape::assertFollowsSuitePattern('tarmac', dirname(__DIR__, 2).'/config/tarmac.php');
});

it('registers its flows with impex', function (): void {
    expect(Impex::flows()->class('tarmac-parse'))->toBe(ParseDocumentFlow::class)
        ->and(Impex::flows()->class('tarmac-extract'))->toBe(ExtractFieldsFlow::class)
        ->and(Impex::flows()->class('tarmac-analyze'))->toBe(AnalyzeParseFlow::class);
});

it('registers its agents with cortex, and not with the integration off', function (): void {
    expect(app(AgentRegistry::class)->get(ParserAgent::NAME))->toBe(ParserAgent::class)
        ->and(app(AgentRegistry::class)->get(ExtractorAgent::NAME))->toBe(ExtractorAgent::class)
        ->and(app(AgentRegistry::class)->names())->toContain('tarmac-splitter', 'tarmac-outliner', 'tarmac-schema-builder');

    $this->rebootWith(['tarmac.cortex.enabled' => false]);

    expect(app(AgentRegistry::class)->has(ParserAgent::NAME))->toBeFalse()
        ->and(app(AgentRegistry::class)->has(ExtractorAgent::NAME))->toBeFalse()
        ->and(app(AgentRegistry::class)->has('tarmac-splitter'))->toBeFalse()
        ->and((new ExtractorAgent)->instructions())->toStartWith('You extract fields from a document.');
});

it('still parses and extracts with the cortex integration off', function (): void {
    $this->rebootWith(['tarmac.cortex.enabled' => false]);

    ParserAgent::fake([['pages' => 1, 'blocks' => [['page' => 1, 'type' => 'text', 'text' => 'Invoice 1234', 'left' => 0.1, 'top' => 0.1, 'width' => 0.5, 'height' => 0.1]]]]);
    ExtractorAgent::fake([['fields' => [['path' => 'invoice_number', 'value' => '"1234"', 'blocks' => ['p1-b1']]]]]);

    $extraction = Tarmac::process(document(), invoiceSchema());

    expect($extraction->status)->toBe(ExtractionStatus::Completed)
        ->and($extraction->result['invoice_number'])->toBe('1234');
});

it('declares its abilities, the member role getting only what it needs', function (): void {
    $abilities = app(Abilities::class);

    foreach (array_keys(TarmacAbilities::ABILITIES) as $ability) {
        expect($abilities->has($ability))->toBeTrue($ability);
    }

    expect(TarmacAbilities::grantTo(TarmacAbilities::PROCESS))->toBe(['admin', 'member'])
        ->and(TarmacAbilities::grantTo(TarmacAbilities::VIEW_ANY_DOCUMENT))->toBe(['admin'])
        ->and(TarmacAbilities::grantTo('tarmac.unknown'))->toBe([]);
});

it('asks an ability by the name the config gives it', function (): void {
    config()->set('tarmac.abilities.process', 'documents.upload');

    expect(TarmacAbilities::name('process'))->toBe('documents.upload')
        ->and(TarmacAbilities::name('view_audit'))->toBe('tarmac.audit.view');
});

it('gives every model the policy the config names', function (): void {
    foreach ((array) config('tarmac.policies') as $model => $policy) {
        expect(Gate::getPolicyFor($model))->toBeInstanceOf($policy);
    }
});

it('fires a lifecycle event for every hook of every model', function (): void {
    $events = [];

    Event::listen(ModelLifecycleEvent::class, function (ModelLifecycleEvent $event) use (&$events): void {
        $events[$event->model()::class][$event->hook()] = true;
    });

    Tarmac::fakeParser(['Invoice 1234']);
    Tarmac::fakeExtractor([new ExtractedField('invoice_number', '1234', ['p1-b1'])]);

    $extraction = Tarmac::process(document(), invoiceSchema());
    // A parse inserts its blocks in bulk, which fires no model event.
    $block = BlockModel::query()->create(['parse_id' => $extraction->parse->id, 'reference' => 'p9-b9', 'page' => 9, 'position' => 9, 'type' => 'text', 'text' => 'Text.', 'grounding' => 'measured']);

    Tarmac::fakeAnalyzer(AnalysisKind::Outline, ['sections' => []]);

    foreach ([$block, Tarmac::outline($extraction->parse), $extraction, $extraction->parse, $extraction->parse->document] as $model) {
        $model->setAttribute('created_at', now()->addMinute());
        $model->save();
        $model->replicate();
        $model::query()->find($model->getKey());
        $model->delete();
    }

    foreach ([DocumentModel::class, ParseModel::class, BlockModel::class, ExtractionModel::class, AnalysisModel::class] as $class) {
        expect(array_keys($events[$class] ?? []))->toEqualCanonicalizing(Arch::MODEL_HOOKS, $class.' misses a lifecycle event.');
    }
});

it('keeps its records in the tables the config names', function (): void {
    $this->rebootWith(['tarmac.tables' => ['documents' => 'docs', 'parses' => 'doc_parses', 'blocks' => 'doc_blocks', 'extractions' => 'doc_extractions', 'analyses' => 'doc_analyses']]);

    Tarmac::fakeParser(['Invoice 1234']);
    Tarmac::fakeExtractor([new ExtractedField('invoice_number', '1234', ['p1-b1'])]);

    $extraction = Tarmac::process(document(), invoiceSchema());

    expect($extraction->status)->toBe(ExtractionStatus::Completed)
        ->and($extraction->getTable())->toBe('doc_extractions')
        ->and(Schema::hasTable('docs'))->toBeTrue()
        ->and(Schema::hasTable('doc_blocks'))->toBeTrue()
        ->and(Schema::hasTable(Tables::DEFAULTS['documents']))->toBeFalse()
        ->and(DB::table('doc_blocks')->count())->toBe(1)
        ->and(DB::table('doc_parses')->count())->toBe(1)
        ->and(Tarmac::fakeAnalyzer(AnalysisKind::Outline, ['sections' => []]))->not->toBeNull()
        ->and(Tarmac::outline($extraction->parse)->getTable())->toBe('doc_analyses')
        ->and(DB::table('doc_analyses')->count())->toBe(1);
});

it('serves no api and no web mcp when they are switched off', function (): void {
    $this->rebootWith(['tarmac.routes.enabled' => false, 'tarmac.mcp.web.enabled' => false]);

    expect(Route::has('tarmac.documents.index'))->toBeFalse()
        ->and(collect(Route::getRoutes())->contains(fn ($route): bool => $route->uri() === 'mcp/tarmac'))->toBeFalse();
});

it('serves web mcp behind auth by default', function (): void {
    $route = collect(Route::getRoutes())->first(fn ($route): bool => $route->uri() === 'mcp/tarmac' && in_array('POST', $route->methods(), true));

    expect($route?->gatherMiddleware())->toContain('auth:api');

    $this->postJson('mcp/tarmac', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'])->assertUnauthorized();
});

it('publishes its config and its migrations', function (): void {
    expect(array_keys(ServiceProvider::pathsToPublish(TarmacServiceProvider::class, 'tarmac-config')))->toHaveCount(1)
        ->and(array_keys(ServiceProvider::pathsToPublish(TarmacServiceProvider::class, 'tarmac-migrations')))->toHaveCount(1);
});

it('leaves its migration to the host, which publishes it', function (): void {
    $source = realpath(__DIR__.'/../../database/migrations');

    expect(array_map(realpath(...), app('migrator')->paths()))->not->toContain($source);

    $published = fn (): array => glob(database_path('migrations/*_create_tarmac_tables.php')) ?: [];

    try {
        $this->artisan('vendor:publish', ['--tag' => 'tarmac-migrations'])->assertSuccessful();

        expect($published())->toHaveCount(1);
    } finally {
        File::delete($published());
    }
});
