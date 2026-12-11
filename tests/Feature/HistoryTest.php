<?php

declare(strict_types=1);

use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Transport\FakeTransporter;
use RefactorCircus\Cortex\Domains\Tool\Services\ToolRegistry;
use RefactorCircus\Keen\Facades\Keen;
use RefactorCircus\Keystone\Testing\FakePermissions;
use RefactorCircus\Tarmac\Domains\Extraction\Support\ExtractedField;
use RefactorCircus\Tarmac\Facades\Tarmac;
use RefactorCircus\Tarmac\Mcp\TarmacServer;

/**
 * The history tool Keen adds to Tarmac's server, as a fresh context offers
 * it, or null while it is not offered.
 */
function tarmacHistoryTool(): ?Tool
{
    $tool = (new TarmacServer(new FakeTransporter))->createContext()->tools()
        ->first(fn (mixed $tool): bool => $tool instanceof Tool && $tool->name() === 'list-tarmac-history-tool');

    return $tool instanceof Tool ? $tool : null;
}

it('declares no history tool of its own, and gets Keen\'s while it audits', function (): void {
    $names = array_map(fn (string $tool): string => app($tool)->name(), TarmacServer::TOOLS);

    expect($names)->not->toContain('list-tarmac-history-tool')
        ->and(tarmacHistoryTool()?->name())->toBe('list-tarmac-history-tool')
        ->and(Keen::audits('tarmac'))->toBeTrue();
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

it('is pulled by cortex, each tool under the package\'s name', function (): void {
    $tools = app(ToolRegistry::class);

    foreach (TarmacServer::TOOLS as $class) {
        $name = 'tarmac__'.app($class)->name();

        expect($tools->has($name))->toBeTrue($name.' is not in Cortex\'s registry.')
            ->and(strlen($name))->toBeLessThanOrEqual(64);
    }

    expect($tools->has('tarmac__list-tarmac-history-tool'))->toBeTrue()
        ->and($tools->tagsFor('tarmac__parse-document-tool'))->toBe(['tarmac']);
});
