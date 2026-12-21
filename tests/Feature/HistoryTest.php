<?php

declare(strict_types=1);

use Illuminate\Http\Client\StrayRequestException;
use Illuminate\Support\Facades\Http;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Transport\FakeTransporter;
use RefactorCircus\Cortex\Domains\Tool\Services\ToolRegistry;
use RefactorCircus\Keen\Facades\Keen;
use RefactorCircus\Keystone\Testing\FakePermissions;
use RefactorCircus\Tarmac\Domains\Extraction\Support\ExtractedField;
use RefactorCircus\Tarmac\Facades\Tarmac;
use RefactorCircus\Tarmac\Mcp\TarmacServer;

uses(RebootsWithConfig::class);

/**
 * The history tool Tarmac's server offers through Keen, as a fresh context
 * offers it, or null while it is not offered.
 */
function tarmacHistoryTool(): ?Tool
{
    $tool = (new TarmacServer(new FakeTransporter))->createContext()->tools()
        ->first(fn (mixed $tool): bool => $tool instanceof Tool && $tool->name() === 'list-tarmac-history-tool');

    return $tool instanceof Tool ? $tool : null;
}

it('offers Keen\'s history tool by default without declaring it', function (): void {
    $names = array_map(fn (string $tool): string => app($tool)->name(), TarmacServer::TOOLS);

    expect($names)->not->toContain('list-tarmac-history-tool')
        ->and(config('tarmac.keen.history'))->toBe(['routes' => true, 'mcp' => true])
        ->and(tarmacHistoryTool()?->name())->toBe('list-tarmac-history-tool')
        ->and(Keen::audits('tarmac'))->toBeTrue();
});

it('offers the history tool only while tarmac.keen.history.mcp is the boolean true', function (mixed $flag): void {
    config()->set('tarmac.keen.history.mcp', $flag);

    expect(tarmacHistoryTool())->toBeNull();
})->with([false, 'true', 1, null]);

it('serves the history route only while tarmac.keen.history.routes is the boolean true', function (mixed $flag): void {
    $this->rebootWith(['tarmac.keen.history.routes' => $flag]);

    expect(app('router')->getRoutes()->hasNamedRoute('tarmac.history.index'))->toBeFalse()
        ->and(tarmacHistoryTool()?->name())->toBe('list-tarmac-history-tool');

    $this->actingAs(admin())->getJson('api/tarmac/history')->assertNotFound();
})->with([false, 'true', 1]);

it('serves the history route inside Tarmac\'s API group', function (): void {
    $route = app('router')->getRoutes()->getByName('tarmac.history.index');

    expect($route?->uri())->toBe('api/tarmac/history')
        ->and($route?->gatherMiddleware())->toContain('auth:api');
});

it('decides who reads its history, refusing a guest', function (): void {
    expect(Keen::decidesHistory('tarmac'))->toBeTrue()
        ->and(Keen::allowsHistory('tarmac', null))->toBeFalse();

    $this->getJson(route('tarmac.history.index'))->assertUnauthorized();
});

it('serves the whole history only with tarmac.audit.view', function (): void {
    $permissions = FakePermissions::install();
    $member = member('Grace Hopper', $permissions);

    $this->actingAs($member)->getJson(route('tarmac.history.index'))->assertForbidden();

    $permissions->grant($member, 'tarmac.audit.view');

    $this->actingAs($member)->getJson(route('tarmac.history.index'))->assertOk();
});

it('lets every signed-in user read the history while authorization is off', function (): void {
    config()->set('tarmac.authorization.enabled', false);

    $this->actingAs(user())->getJson(route('tarmac.history.index'))->assertOk();
});

it('records what people do, and not a run\'s own bookkeeping', function (): void {
    $this->actingAs($admin = admin());

    Tarmac::fakeParser(['Invoice 1234']);
    Tarmac::fakeExtractor([new ExtractedField('invoice_number', '1234', ['p1-b1'])]);

    $document = document($admin);
    Tarmac::process($document, invoiceSchema());

    $this->deleteJson(route('tarmac.documents.destroy', $document->uuid))->assertNoContent();

    $actions = array_column($this->getJson(route('tarmac.history.index'))->assertOk()->json('data'), 'action');

    expect($actions)->toEqualCanonicalizing(['document.stored', 'parse.requested', 'extraction.requested', 'document.deleted']);
});

it('serves no history and offers no history tool with auditing off', function (): void {
    config()->set('tarmac.audit.enabled', false);

    expect(Keen::audits('tarmac'))->toBeFalse()
        ->and(tarmacHistoryTool())->toBeNull();

    $this->actingAs(admin())->getJson(route('tarmac.history.index'))->assertNotFound();
});

it('is pulled by cortex, each declared tool under the package\'s name', function (): void {
    $tools = app(ToolRegistry::class);

    foreach (TarmacServer::TOOLS as $class) {
        $name = 'tarmac__'.app($class)->name();

        expect($tools->has($name))->toBeTrue($name.' is not in Cortex\'s registry.')
            ->and(strlen($name))->toBeLessThanOrEqual(64);
    }

    // Cortex 4 reads the tools TarmacServer::createContext() serves, so the
    // history tool Tarmac opts in to reaches agents too.
    expect($tools->has('tarmac__list-tarmac-history-tool'))->toBeTrue()
        ->and($tools->tagsFor('tarmac__parse-document-tool'))->toBe(['tarmac']);
});

it('fails a test that sends a request no fake answers', function (): void {
    expect(fn () => Http::get('https://stray.invalid/'))->toThrow(StrayRequestException::class);
});
