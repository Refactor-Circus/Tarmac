<?php

declare(strict_types=1);

use RefactorCircus\Keystone\Testing\FakePermissions;
use RefactorCircus\Tarmac\Domains\Analysis\Enums\AnalysisKind;
use RefactorCircus\Tarmac\Domains\Analysis\Mcp\Tools\ListAnalysesTool;
use RefactorCircus\Tarmac\Domains\Analysis\Mcp\Tools\OutlineParseTool;
use RefactorCircus\Tarmac\Domains\Analysis\Mcp\Tools\ShowAnalysisTool;
use RefactorCircus\Tarmac\Domains\Analysis\Mcp\Tools\SplitParseTool;
use RefactorCircus\Tarmac\Domains\Analysis\Mcp\Tools\SuggestSchemaTool;
use RefactorCircus\Tarmac\Domains\Document\Mcp\Tools\DeleteDocumentTool;
use RefactorCircus\Tarmac\Domains\Document\Mcp\Tools\ListDocumentsTool;
use RefactorCircus\Tarmac\Domains\Document\Mcp\Tools\ShowDocumentTool;
use RefactorCircus\Tarmac\Domains\Document\Mcp\Tools\StoreDocumentTool;
use RefactorCircus\Tarmac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Tarmac\Domains\Extraction\Mcp\Tools\ExtractFieldsTool;
use RefactorCircus\Tarmac\Domains\Extraction\Mcp\Tools\ListExtractionsTool;
use RefactorCircus\Tarmac\Domains\Extraction\Mcp\Tools\ShowExtractionTool;
use RefactorCircus\Tarmac\Domains\Extraction\Support\ExtractedField;
use RefactorCircus\Tarmac\Domains\Parse\Mcp\Tools\ListParsesTool;
use RefactorCircus\Tarmac\Domains\Parse\Mcp\Tools\ParseDocumentTool;
use RefactorCircus\Tarmac\Domains\Parse\Mcp\Tools\ShowParseTool;
use RefactorCircus\Tarmac\Facades\Tarmac;
use RefactorCircus\Tarmac\Mcp\TarmacServer;

beforeEach(function (): void {
    Tarmac::fakeParser(['Invoice 1234', 'Total: $90.00']);
    Tarmac::fakeExtractor([
        new ExtractedField('invoice_number', '1234', ['p1-b1']),
        new ExtractedField('total', 95.0, ['p1-b2']),
    ]);
});

/**
 * The structured content of a tool's answer.
 *
 * @return array<string, mixed>
 */
function structured(mixed $response): array
{
    return (fn (): array => $this->response->toArray()['result']['structuredContent'] ?? [])->call($response);
}

it('takes a document from upload to extracted fields, each answer matching its schema', function (): void {
    $this->actingAs(member());

    $document = structured(mcpTool(StoreDocumentTool::class, ['name' => 'invoice.pdf', 'content' => base64_encode(pdf())])->assertOk())['data']['id'];

    $parse = structured(mcpTool(ParseDocumentTool::class, ['document' => $document])->assertOk())['data'];

    expect($parse['status'])->toBe('completed')->and($parse)->not->toHaveKey('blocks');

    $shown = structured(mcpTool(ShowParseTool::class, ['parse' => $parse['id']])->assertOk())['data'];

    expect($shown['blocks'])->toHaveCount(2)
        ->and($shown['blocks'][0])->toMatchArray(['reference' => 'p1-b1', 'page' => 1, 'type' => 'text', 'grounding' => 'measured'])
        ->and($shown['markdown'])->toContain('Invoice 1234');

    $extraction = structured(mcpTool(ExtractFieldsTool::class, ['parse' => $parse['id'], 'schema' => invoiceSchema(), 'instructions' => 'USD.'])->assertOk())['data'];

    expect($extraction['status'])->toBe('completed')
        ->and($extraction['result'])->toMatchArray(['invoice_number' => '1234', 'total' => 95.0])
        ->and($extraction['needs_review'])->toBeTrue()
        ->and($extraction['fields'][1]['reasons'])->toBe(['not_found_in_source']);

    expect(structured(mcpTool(ShowExtractionTool::class, ['extraction' => $extraction['id']])->assertOk())['data']['id'])->toBe($extraction['id'])
        ->and(structured(mcpTool(ShowDocumentTool::class, ['document' => $document])->assertOk())['data']['name'])->toBe('invoice.pdf')
        ->and(structured(mcpTool(ListDocumentsTool::class)->assertOk())['data'])->toHaveCount(1)
        ->and(structured(mcpTool(ListParsesTool::class, ['document' => $document])->assertOk())['data'][0]['id'])->toBe($parse['id'])
        ->and(structured(mcpTool(ListExtractionsTool::class, ['parse' => $parse['id']])->assertOk())['data'][0]['id'])->toBe($extraction['id'])
        ->and(structured(mcpTool(DeleteDocumentTool::class, ['document' => $document])->assertOk()))->toBe(['deleted' => true])
        ->and(DocumentModel::query()->count())->toBe(0);
});

it('refuses a guest, and someone else\'s document', function (): void {
    mcpTool(ListDocumentsTool::class)->assertHasErrors(['Unauthorized.']);

    $permissions = FakePermissions::install();
    $document = document(member('Ada Lovelace', $permissions));

    $this->actingAs(member('Grace Hopper', $permissions));

    mcpTool(ShowDocumentTool::class, ['document' => $document->uuid])->assertHasErrors(['Unauthorized.']);
    mcpTool(ParseDocumentTool::class, ['document' => $document->uuid])->assertHasErrors(['Unauthorized.']);

    expect(structured(mcpTool(ListDocumentsTool::class)->assertOk())['data'])->toBe([]);
});

it('answers an unknown record as not found', function (): void {
    $this->actingAs(member());

    mcpTool(ShowParseTool::class, ['parse' => 'nope'])->assertHasErrors(['Not found.']);
    mcpTool(ExtractFieldsTool::class, ['parse' => 'nope', 'schema' => invoiceSchema()])->assertHasErrors(['Not found.']);
});

it('declares an output schema for every tool', function (string $tool): void {
    expect(app($tool)->toArray()['outputSchema'] ?? [])->not->toBe([]);
})->with(TarmacServer::TOOLS);

it('splits, outlines and proposes a schema through tools', function (): void {
    $this->actingAs($member = member());

    Tarmac::fakeAnalyzer(AnalysisKind::Split, ['pages' => [], 'segments' => []]);
    Tarmac::fakeAnalyzer(AnalysisKind::Outline, ['sections' => []]);
    Tarmac::fakeAnalyzer(AnalysisKind::Schema, ['schema' => invoiceSchema()]);

    $parse = Tarmac::parse(document($member))->uuid;

    $split = structured(mcpTool(SplitParseTool::class, ['parse' => $parse, 'types' => [['name' => 'invoice', 'description' => 'A bill.']]])->assertOk())['data'];

    expect($split)->toMatchArray(['kind' => 'split', 'status' => 'completed', 'needs_review' => false])
        ->and(structured(mcpTool(OutlineParseTool::class, ['parse' => $parse])->assertOk())['data']['result'])->toBe(['sections' => []])
        ->and(structured(mcpTool(SuggestSchemaTool::class, ['parse' => $parse, 'instructions' => 'For AP.'])->assertOk())['data']['result']['schema']['type'])->toBe('object')
        ->and(structured(mcpTool(ShowAnalysisTool::class, ['analysis' => $split['id']])->assertOk())['data']['id'])->toBe($split['id'])
        ->and(structured(mcpTool(ListAnalysesTool::class, ['parse' => $parse])->assertOk())['data'])->toHaveCount(3)
        ->and(structured(mcpTool(ListAnalysesTool::class, ['parse' => $parse, 'kind' => 'schema'])->assertOk())['data'])->toHaveCount(1)
        ->and(structured(mcpTool(ExtractFieldsTool::class, ['parse' => $parse, 'schema' => invoiceSchema(), 'first_page' => 1, 'last_page' => 1])->assertOk())['data']['last_page'])->toBe(1);

    mcpTool(ShowAnalysisTool::class, ['analysis' => 'nope'])->assertHasErrors(['Not found.']);
});
