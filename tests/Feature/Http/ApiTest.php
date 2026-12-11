<?php

declare(strict_types=1);

use Illuminate\Http\UploadedFile;
use RefactorCircus\Keystone\Testing\FakePermissions;
use RefactorCircus\Tarmac\Domains\Analysis\Enums\AnalysisKind;
use RefactorCircus\Tarmac\Domains\Extraction\Support\ExtractedField;
use RefactorCircus\Tarmac\Facades\Tarmac;

beforeEach(function (): void {
    Tarmac::fakeParser(['Invoice 1234', 'Total: $90.00']);
    Tarmac::fakeExtractor([
        new ExtractedField('invoice_number', '1234', ['p1-b1']),
        new ExtractedField('total', 90.0, ['p1-b2']),
    ]);
});

it('takes a document from upload to extracted fields', function (): void {
    $this->actingAs(member());

    $document = $this->postJson(route('tarmac.documents.store'), ['name' => 'invoice.pdf', 'content' => base64_encode(pdf())])
        ->assertCreated()
        ->assertJsonPath('data.name', 'invoice.pdf')
        ->assertJsonPath('data.mime_type', 'application/pdf')
        ->json('data.id');

    $parse = $this->postJson(route('tarmac.parses.store', $document))
        ->assertAccepted()
        ->assertJsonPath('data.document', $document)
        ->assertJsonPath('data.status', 'completed')
        ->assertJsonMissingPath('data.blocks')
        ->json('data.id');

    $this->getJson(route('tarmac.parses.show', $parse))
        ->assertOk()
        ->assertJsonPath('data.markdown', "<!-- page 1 -->\n\nInvoice 1234\n\nTotal: $90.00")
        ->assertJsonPath('data.blocks.1.reference', 'p1-b2')
        ->assertJsonPath('data.blocks.1.grounding', 'measured')
        ->assertJsonPath('data.blocks.1.box.left', 0.1);

    $extraction = $this->postJson(route('tarmac.extractions.store', $parse), ['schema' => invoiceSchema()])
        ->assertAccepted()
        ->assertJsonPath('data.parse', $parse)
        ->assertJsonPath('data.status', 'completed')
        ->json('data.id');

    $this->getJson(route('tarmac.extractions.show', $extraction))
        ->assertOk()
        ->assertJsonPath('data.result.invoice_number', '1234')
        ->assertJsonPath('data.result.total', 90)
        ->assertJsonPath('data.needs_review', false)
        ->assertJsonPath('data.fields.0.blocks.0.reference', 'p1-b1');

    $this->getJson(route('tarmac.documents.index'))->assertOk()->assertJsonCount(1, 'data');
    $this->getJson(route('tarmac.parses.index', $document))->assertOk()->assertJsonPath('data.0.id', $parse);
    $this->getJson(route('tarmac.extractions.index', $parse))->assertOk()->assertJsonPath('data.0.id', $extraction);
    $this->getJson(route('tarmac.documents.show', $document))->assertOk()->assertJsonPath('data.id', $document);

    $this->deleteJson(route('tarmac.documents.destroy', $document))->assertNoContent();
    $this->getJson(route('tarmac.extractions.show', $extraction))->assertNotFound()->assertExactJson(['message' => 'Not found.']);
});

it('refuses a guest', function (string $method, string $route, array $parameters): void {
    $this->json($method, route($route, $parameters))->assertUnauthorized();
})->with([
    ['GET', 'tarmac.documents.index', []],
    ['POST', 'tarmac.documents.store', []],
    ['GET', 'tarmac.documents.show', ['x']],
    ['DELETE', 'tarmac.documents.destroy', ['x']],
    ['GET', 'tarmac.parses.index', ['x']],
    ['POST', 'tarmac.parses.store', ['x']],
    ['GET', 'tarmac.parses.show', ['x']],
    ['GET', 'tarmac.extractions.index', ['x']],
    ['POST', 'tarmac.extractions.store', ['x']],
    ['GET', 'tarmac.extractions.show', ['x']],
    ['GET', 'tarmac.analyses.index', ['x']],
    ['POST', 'tarmac.analyses.split', ['x']],
    ['POST', 'tarmac.analyses.outline', ['x']],
    ['POST', 'tarmac.analyses.schema', ['x']],
    ['GET', 'tarmac.analyses.show', ['x']],
]);

it('refuses an upload from someone who may not process documents', function (): void {
    FakePermissions::install();

    $this->actingAs(user())->postJson(route('tarmac.documents.store'), ['name' => 'invoice.pdf', 'content' => base64_encode(pdf())])->assertForbidden();
});

it('keeps one person\'s documents, parses and extractions from another', function (): void {
    $permissions = FakePermissions::install();
    $ada = member('Ada Lovelace', $permissions);
    $grace = member('Grace Hopper', $permissions);

    $document = document($ada);
    $extraction = Tarmac::process($document, invoiceSchema());
    $parse = $extraction->parse;

    $this->actingAs($grace);

    $this->getJson(route('tarmac.documents.index'))->assertOk()->assertJsonCount(0, 'data');
    $this->getJson(route('tarmac.documents.show', $document->uuid))->assertForbidden();
    $this->deleteJson(route('tarmac.documents.destroy', $document->uuid))->assertForbidden();
    $this->getJson(route('tarmac.parses.index', $document->uuid))->assertForbidden();
    $this->postJson(route('tarmac.parses.store', $document->uuid))->assertForbidden();
    $this->getJson(route('tarmac.parses.show', $parse->uuid))->assertForbidden();
    $this->getJson(route('tarmac.extractions.index', $parse->uuid))->assertForbidden();
    $this->postJson(route('tarmac.extractions.store', $parse->uuid), ['schema' => invoiceSchema()])->assertForbidden();
    $this->getJson(route('tarmac.extractions.show', $extraction->uuid))->assertForbidden();
});

it('opens everyone\'s documents to tarmac.documents.view-any', function (): void {
    $permissions = FakePermissions::install();
    $document = document(member('Grace Hopper', $permissions));
    $parse = Tarmac::parse($document);

    $this->actingAs(admin('Ada Lovelace', $permissions));

    $this->getJson(route('tarmac.documents.index'))->assertOk()->assertJsonCount(1, 'data');
    $this->getJson(route('tarmac.parses.show', $parse->uuid))->assertOk();
    $this->postJson(route('tarmac.extractions.store', $parse->uuid), ['schema' => invoiceSchema()])->assertAccepted();
});

it('lets every signed-in user in while authorization is off', function (): void {
    config()->set('tarmac.authorization.enabled', false);

    $document = document(user('Grace Hopper'));

    $this->actingAs(user('Ada Lovelace'))->getJson(route('tarmac.documents.show', $document->uuid))->assertOk();
});

it('validates what it is sent', function (): void {
    $this->actingAs($member = member());

    $this->postJson(route('tarmac.documents.store'), [])->assertJsonValidationErrors(['name', 'content']);
    $this->postJson(route('tarmac.documents.store'), ['name' => 'notes.txt', 'content' => base64_encode('words')])->assertJsonValidationErrors(['content']);

    $document = document($member);

    $this->postJson(route('tarmac.parses.store', $document->uuid), ['parser' => 'abbyy'])->assertJsonValidationErrors(['parser']);

    $parse = Tarmac::parse($document);

    $this->postJson(route('tarmac.extractions.store', $parse->uuid), [])->assertJsonValidationErrors(['schema']);
    $this->postJson(route('tarmac.extractions.store', $parse->uuid), ['schema' => ['type' => 'object', 'properties' => ['when' => ['type' => 'date']]]])
        ->assertJsonValidationErrors(['schema' => '[when] has the type [date]']);
    $this->getJson(route('tarmac.documents.index', ['per_page' => 1000]))->assertJsonValidationErrors(['per_page']);
});

it('answers an unknown record as not found', function (string $route): void {
    $this->actingAs(member())->getJson(route($route, 'nope'))->assertNotFound()->assertExactJson(['message' => 'Not found.']);
})->with(['tarmac.documents.show', 'tarmac.parses.show', 'tarmac.extractions.show', 'tarmac.parses.index', 'tarmac.extractions.index']);

it('pages its lists by cursor', function (): void {
    $this->actingAs($member = member());

    document($member, 'one.pdf');
    document($member, 'two.pdf');
    document($member, 'three.pdf');

    $first = $this->getJson(route('tarmac.documents.index', ['per_page' => 2]))->assertOk()->assertJsonCount(2, 'data');

    $this->getJson(route('tarmac.documents.index', ['per_page' => 2, 'cursor' => $first->json('meta.next_cursor')]))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'one.pdf');
});

it('takes a multipart upload as it takes base64', function (): void {
    $this->actingAs(member());

    $this->post(route('tarmac.documents.store'), ['file' => UploadedFile::fake()->createWithContent('scan.pdf', pdf())], ['Accept' => 'application/json'])
        ->assertCreated()
        ->assertJsonPath('data.name', 'scan.pdf')
        ->assertJsonPath('data.bytes', strlen(pdf()));

    $this->post(route('tarmac.documents.store'), ['name' => 'renamed.pdf', 'file' => UploadedFile::fake()->createWithContent('scan.pdf', pdf())], ['Accept' => 'application/json'])
        ->assertCreated()
        ->assertJsonPath('data.name', 'renamed.pdf');

    $this->post(route('tarmac.documents.store'), ['file' => UploadedFile::fake()->createWithContent('notes.txt', 'words')], ['Accept' => 'application/json'])
        ->assertJsonValidationErrors(['content']);
});

it('splits, outlines and proposes a schema for a parse, and extracts from some of its pages', function (): void {
    $this->actingAs($member = member());

    Tarmac::fakeAnalyzer(AnalysisKind::Split, ['pages' => [['page' => 1, 'type' => 'invoice', 'starts_document' => true]], 'segments' => [['type' => 'invoice', 'first_page' => 1, 'last_page' => 1, 'page_count' => 1]]]);
    Tarmac::fakeAnalyzer(AnalysisKind::Outline, ['sections' => []]);
    Tarmac::fakeAnalyzer(AnalysisKind::Schema, ['schema' => invoiceSchema()]);

    $parse = Tarmac::parse(document($member))->uuid;

    $split = $this->postJson(route('tarmac.analyses.split', $parse), ['types' => [['name' => 'invoice']]])
        ->assertAccepted()
        ->assertJsonPath('data.kind', 'split')
        ->assertJsonPath('data.status', 'completed')
        ->assertJsonPath('data.result.segments.0.type', 'invoice')
        ->json('data.id');

    $this->postJson(route('tarmac.analyses.split', $parse), [])->assertJsonValidationErrors(['types']);
    $this->postJson(route('tarmac.analyses.outline', $parse))->assertAccepted()->assertJsonPath('data.kind', 'outline')->assertJsonPath('data.input', null);
    $this->postJson(route('tarmac.analyses.schema', $parse), ['instructions' => 'For AP.'])->assertAccepted()->assertJsonPath('data.result.schema.type', 'object');

    $this->getJson(route('tarmac.analyses.show', $split))->assertOk()->assertJsonPath('data.id', $split);
    $this->getJson(route('tarmac.analyses.index', $parse))->assertOk()->assertJsonCount(3, 'data');
    $this->getJson(route('tarmac.analyses.index', [$parse, 'kind' => 'outline']))->assertOk()->assertJsonCount(1, 'data');
    $this->getJson(route('tarmac.analyses.index', [$parse, 'kind' => 'summary']))->assertJsonValidationErrors(['kind']);

    $this->postJson(route('tarmac.extractions.store', $parse), ['schema' => invoiceSchema(), 'first_page' => 1, 'last_page' => 1])
        ->assertAccepted()
        ->assertJsonPath('data.first_page', 1)
        ->assertJsonPath('data.last_page', 1);

    $this->actingAs(member('Linus Torvalds', FakePermissions::install()));

    $this->postJson(route('tarmac.analyses.outline', $parse))->assertForbidden();
    $this->getJson(route('tarmac.analyses.show', $split))->assertForbidden();
});
