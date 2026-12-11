<?php

declare(strict_types=1);

use Illuminate\Validation\ValidationException;
use Laravel\Ai\Prompts\AgentPrompt;
use RefactorCircus\Impex\Domains\Run\Models\RunModel;
use RefactorCircus\Tarmac\Domains\Analysis\Actions\ListAnalysesAction;
use RefactorCircus\Tarmac\Domains\Analysis\Actions\SettleAnalysisAction;
use RefactorCircus\Tarmac\Domains\Analysis\Actions\ShowAnalysisAction;
use RefactorCircus\Tarmac\Domains\Analysis\Agents\OutlinerAgent;
use RefactorCircus\Tarmac\Domains\Analysis\Agents\SchemaAgent;
use RefactorCircus\Tarmac\Domains\Analysis\Agents\SplitterAgent;
use RefactorCircus\Tarmac\Domains\Analysis\Data\ListAnalysesData;
use RefactorCircus\Tarmac\Domains\Analysis\Enums\AnalysisKind;
use RefactorCircus\Tarmac\Domains\Analysis\Enums\AnalysisStatus;
use RefactorCircus\Tarmac\Domains\Extraction\Support\ExtractedField;
use RefactorCircus\Tarmac\Domains\Parse\Actions\SettleParseAction;
use RefactorCircus\Tarmac\Domains\Parse\Enums\BlockType;
use RefactorCircus\Tarmac\Domains\Parse\Enums\ParseStatus;
use RefactorCircus\Tarmac\Domains\Parse\Models\ParseModel;
use RefactorCircus\Tarmac\Domains\Parse\Support\ParsedBlock;
use RefactorCircus\Tarmac\Domains\Parse\Support\ParsedDocument;
use RefactorCircus\Tarmac\Facades\Tarmac;
use RefactorCircus\Tarmac\Support\FlowRunner;

/**
 * A completed parse of a five-page scan: a two-page invoice, a packing
 * slip, a blank page and another invoice.
 */
function scannedFile(): ParseModel
{
    Tarmac::fakeParser(new ParsedDocument(5, [
        new ParsedBlock(1, BlockType::Title, 'Invoice 1234'),
        new ParsedBlock(1, BlockType::Text, 'Bill to: Seclock. Page 1 of 2'),
        new ParsedBlock(2, BlockType::Text, 'Invoice 1234 continued. Page 2 of 2. Total $90.00'),
        new ParsedBlock(3, BlockType::Title, 'Packing Slip'),
        new ParsedBlock(5, BlockType::Title, 'Invoice 1235'),
        new ParsedBlock(5, BlockType::Text, 'Total $12.00'),
    ]));

    return Tarmac::parse(document());
}

/**
 * A completed parse of a manual with numbered sections.
 */
function manual(): ParseModel
{
    Tarmac::fakeParser(new ParsedDocument(3, [
        new ParsedBlock(1, BlockType::Header, 'L9000 Series Service Manual'),
        new ParsedBlock(1, BlockType::Title, 'L9000 Series Service Manual'),
        new ParsedBlock(1, BlockType::Heading, '1 Installation'),
        new ParsedBlock(1, BlockType::Text, 'Mount the lock body in the door.'),
        new ParsedBlock(2, BlockType::Heading, '1.1 Door preparation'),
        new ParsedBlock(2, BlockType::Heading, '1.2 Handing'),
        new ParsedBlock(3, BlockType::Heading, '2 Troubleshooting'),
    ]));

    return Tarmac::parse(document());
}

it('classifies every page and splits the file into its documents', function (): void {
    $parse = scannedFile();

    SplitterAgent::fake([['pages' => [
        ['page' => 1, 'type' => 'invoice', 'starts_document' => true],
        ['page' => 2, 'type' => 'Invoice', 'starts_document' => false],
        ['page' => 3, 'type' => 'packing_slip', 'starts_document' => true],
        ['page' => 4, 'type' => 'packing_slip', 'starts_document' => false],
        ['page' => 5, 'type' => 'invoice', 'starts_document' => true],
    ]]]);

    $split = Tarmac::split($parse, [['name' => 'invoice', 'description' => 'A bill.'], ['name' => 'packing_slip']]);

    expect($split->kind)->toBe(AnalysisKind::Split)
        ->and($split->status)->toBe(AnalysisStatus::Completed)
        ->and($split->needs_review)->toBeFalse()
        ->and($split->input)->toBe(['types' => [['name' => 'invoice', 'description' => 'A bill.'], ['name' => 'packing_slip']]])
        ->and(array_column($split->result['pages'], 'type'))->toBe(['invoice', 'invoice', 'packing_slip', 'packing_slip', 'invoice'])
        ->and($split->result['segments'])->toBe([
            ['type' => 'invoice', 'first_page' => 1, 'last_page' => 2, 'page_count' => 2],
            ['type' => 'packing_slip', 'first_page' => 3, 'last_page' => 4, 'page_count' => 2],
            ['type' => 'invoice', 'first_page' => 5, 'last_page' => 5, 'page_count' => 1],
        ])
        ->and($split->usage)->toHaveKeys(['input_tokens', 'output_tokens'])
        ->and(RunModel::query()->where('flow', FlowRunner::ANALYZE)->sole()->tags)->toBe(['tarmac_analysis' => $split->uuid]);
});

it('keeps two documents of one type apart, and starts a new one where the type changes', function (): void {
    $parse = scannedFile();

    SplitterAgent::fake([['pages' => [
        ['page' => 1, 'type' => 'invoice', 'starts_document' => false],
        ['page' => 2, 'type' => 'invoice', 'starts_document' => true],
        ['page' => 3, 'type' => 'packing_slip', 'starts_document' => false],
        ['page' => 4, 'type' => 'packing_slip', 'starts_document' => false],
        ['page' => 5, 'type' => 'packing_slip', 'starts_document' => false],
    ]]]);

    $segments = Tarmac::split($parse, [['name' => 'invoice'], ['name' => 'packing_slip']])->result['segments'];

    expect(array_map(fn (array $segment): array => [$segment['type'], $segment['first_page'], $segment['last_page']], $segments))
        ->toBe([['invoice', 1, 1], ['invoice', 2, 2], ['packing_slip', 3, 5]]);
});

it('marks a split for review when a page got no type it was offered', function (): void {
    $parse = scannedFile();

    SplitterAgent::fake([['pages' => [
        ['page' => 1, 'type' => 'invoice', 'starts_document' => true],
        ['page' => 2, 'type' => 'receipt', 'starts_document' => false],
        ['page' => 9, 'type' => 'invoice', 'starts_document' => true],
    ]]]);

    $split = Tarmac::split($parse, [['name' => 'invoice']]);

    expect($split->needs_review)->toBeTrue()
        ->and(array_column($split->result['pages'], 'type'))->toBe(['invoice', null, null, null, null])
        ->and($split->result['pages'])->toHaveCount(5)
        ->and(array_sum(array_column($split->result['segments'], 'page_count')))->toBe(5);
});

it('shows the splitter the types and the start of each page', function (): void {
    config()->set('tarmac.limits.page_bytes', 30);

    $parse = scannedFile();

    SplitterAgent::fake([['pages' => []]]);

    Tarmac::split($parse, [['name' => 'invoice', 'description' => 'A bill.'], ['name' => 'packing_slip']]);

    SplitterAgent::assertPrompted(fn (AgentPrompt $prompt): bool => str_contains($prompt->prompt, "- invoice: A bill.\n- packing_slip\n")
        && str_contains($prompt->prompt, "Page 2:\nInvoice 1234 continued. Page 2\n")
        && str_contains($prompt->prompt, "Page 4:\n(blank)")
        && ! str_contains($prompt->prompt, 'Total $90.00'));
});

it('refuses a split without types, or with one named twice', function (array $types): void {
    $parse = scannedFile();

    expect(fn () => Tarmac::split($parse, $types))->toThrow(ValidationException::class);
})->with([
    'none' => [[]],
    'unnamed' => [[['description' => 'A bill.']]],
    'twice' => [[['name' => 'invoice'], ['name' => 'Invoice']]],
]);

it('extracts from one document of a split file', function (): void {
    $parse = scannedFile();

    $extractor = Tarmac::fakeExtractor(fn (ParseModel $read): array => [
        new ExtractedField('invoice_number', '1235', [$read->blocks->firstWhere('text', 'Invoice 1235')->reference]),
        new ExtractedField('total', 90.0, ['p2-b1']),
    ]);

    $extraction = Tarmac::extract($parse, invoiceSchema(), firstPage: 5, lastPage: 5);

    $extractor->assertExtracted(fn (ParseModel $read): bool => $read->blocks->pluck('page')->unique()->all() === [5]);

    expect($extraction->first_page)->toBe(5)
        ->and($extraction->result['invoice_number'])->toBe('1235')
        ->and(collect($extraction->fields)->firstWhere('path', 'total')['reasons'])->toBe(['unknown_block', 'no_source']);

    expect(fn () => Tarmac::extract($parse, invoiceSchema(), firstPage: 3, lastPage: 2))->toThrow(ValidationException::class, 'must not come before');
});

it('outlines a parse as nested sections, each tied to its heading', function (): void {
    $parse = manual();

    OutlinerAgent::fake([['sections' => [
        ['block' => 'p1-b3', 'title' => 'Installation', 'level' => 1],
        ['block' => '[p2-b1]', 'title' => 'Door preparation', 'level' => 2],
        ['block' => 'p2-b2', 'title' => '', 'level' => 2],
        ['block' => 'p3-b1', 'title' => 'Troubleshooting', 'level' => 1],
    ]]]);

    $outline = Tarmac::outline($parse);

    expect($outline->kind)->toBe(AnalysisKind::Outline)
        ->and($outline->status)->toBe(AnalysisStatus::Completed)
        ->and($outline->needs_review)->toBeFalse()
        ->and($outline->result['sections'])->toBe([
            ['title' => 'Installation', 'level' => 1, 'block' => 'p1-b3', 'page' => 1, 'children' => [
                ['title' => 'Door preparation', 'level' => 2, 'block' => 'p2-b1', 'page' => 2, 'children' => []],
                ['title' => '1.2 Handing', 'level' => 2, 'block' => 'p2-b2', 'page' => 2, 'children' => []],
            ]],
            ['title' => 'Troubleshooting', 'level' => 1, 'block' => 'p3-b1', 'page' => 3, 'children' => []],
        ]);
});

it('orders sections as the document does, and drops one that cites no block', function (): void {
    $parse = manual();

    OutlinerAgent::fake([['sections' => [
        ['block' => 'p3-b1', 'title' => 'Troubleshooting', 'level' => 1],
        ['block' => 'p9-b9', 'title' => 'Made up', 'level' => 1],
        ['block' => 'p2-b1', 'title' => 'Door preparation', 'level' => 9],
    ]]]);

    $outline = Tarmac::outline($parse);

    expect($outline->needs_review)->toBeTrue()
        ->and(array_column($outline->result['sections'], 'title'))->toBe(['Door preparation', 'Troubleshooting'])
        ->and($outline->result['sections'][0]['level'])->toBe(6);
});

it('shows the outliner the headings a parser marked, or the start of every block when it marked none', function (): void {
    OutlinerAgent::fake([['sections' => []], ['sections' => []]]);

    Tarmac::outline(manual());

    OutlinerAgent::assertPrompted(fn (AgentPrompt $prompt): bool => str_contains($prompt->prompt, "[p2-b2] (heading, page 2)\n1.2 Handing")
        && ! str_contains($prompt->prompt, 'Mount the lock body'));

    Tarmac::fakeParser(['SECTION ONE', str_repeat('Long paragraph. ', 40)]);
    Tarmac::outline(Tarmac::parse(document()));

    OutlinerAgent::assertPrompted(fn (AgentPrompt $prompt): bool => str_contains($prompt->prompt, 'The start of every block')
        && str_contains($prompt->prompt, 'SECTION ONE')
        && strlen($prompt->prompt) < 400);
});

it('proposes a schema an extraction takes as it is', function (): void {
    Tarmac::fakeParser(['Invoice 1234', 'Total: $90.00']);
    $parse = Tarmac::parse(document());

    SchemaAgent::fake([['schema' => "```json\n".json_encode(invoiceSchema())."\n```"]]);

    $analysis = Tarmac::suggestSchema($parse, 'Accounts payable needs the totals.');

    SchemaAgent::assertPrompted(fn (AgentPrompt $prompt): bool => str_contains($prompt->prompt, "What the data is wanted for:\nAccounts payable needs the totals.")
        && str_contains($prompt->prompt, "[p1-b2] (text, page 1)\nTotal: $90.00"));

    expect($analysis->kind)->toBe(AnalysisKind::Schema)
        ->and($analysis->status)->toBe(AnalysisStatus::Completed)
        ->and($analysis->input)->toBe(['instructions' => 'Accounts payable needs the totals.'])
        ->and($analysis->result['schema'])->toBe(invoiceSchema());

    Tarmac::fakeExtractor([new ExtractedField('invoice_number', '1234', ['p1-b1'])]);

    expect(Tarmac::extract($parse, $analysis->result['schema'])->result['invoice_number'])->toBe('1234');
});

it('fails a proposed schema it could not extract with, saying why', function (string $proposed, string $failure): void {
    Tarmac::fakeParser(['Invoice 1234']);
    $parse = Tarmac::parse(document());

    SchemaAgent::fake([['schema' => $proposed]]);

    $analysis = Tarmac::suggestSchema($parse);

    expect($analysis->status)->toBe(AnalysisStatus::Failed)
        ->and($analysis->failure)->toContain($failure)
        ->and($analysis->result)->toBeNull();
})->with([
    'not json' => ['an object with a number and a total', 'is not JSON'],
    'a type it does not extract' => ['{"type": "object", "properties": {"when": {"type": "date"}}}', '[when] has the type [date]'],
]);

it('waits for a parse that is still running, and fails with one that fails', function (): void {
    config()->set('tarmac.flows.sync', false);
    Queue::fake();

    $outliner = Tarmac::fakeAnalyzer(AnalysisKind::Outline, ['sections' => []]);
    $splitter = Tarmac::fakeAnalyzer(AnalysisKind::Split);

    $running = Tarmac::parse(document());
    $failing = Tarmac::parse(document());

    $outline = Tarmac::outline($running);
    $split = Tarmac::split($failing, [['name' => 'invoice']]);

    expect($outline->status)->toBe(AnalysisStatus::Pending);

    config()->set('tarmac.flows.sync', true);

    app(SettleParseAction::class)->execute($running, ParseStatus::Completed, new ParsedDocument(1, [new ParsedBlock(1, BlockType::Text, 'Text.')]));
    app(SettleParseAction::class)->execute($failing, ParseStatus::Failed, failure: 'The scan is blank.');

    $outliner->assertAnalyzed(fn (ParseModel $parse): bool => $parse->is($running));
    $splitter->assertNothingAnalyzed();

    expect($outline->refresh()->status)->toBe(AnalysisStatus::Completed)
        ->and($outline->result)->toBe(['sections' => []])
        ->and($split->refresh()->status)->toBe(AnalysisStatus::Failed)
        ->and($split->failure)->toBe('Its parse failed: The scan is blank.');

    expect(fn () => Tarmac::outline($failing->refresh()))->toThrow(ValidationException::class, 'That parse failed');
});

it('fails an analysis of a parse larger than the model is handed', function (): void {
    config()->set('tarmac.limits.model_bytes', 20);

    $parse = manual();

    OutlinerAgent::fake([['sections' => []]]);

    $outline = Tarmac::outline($parse);

    OutlinerAgent::assertNeverPrompted();

    expect($outline->status)->toBe(AnalysisStatus::Failed)
        ->and($outline->failure)->toContain('more than the 20 of tarmac.limits.model_bytes');
});

it('never changes a settled analysis, lists a parse\'s analyses by kind, and shows one', function (): void {
    $parse = manual();

    Tarmac::fakeAnalyzer(AnalysisKind::Outline, ['sections' => []]);
    Tarmac::fakeAnalyzer(AnalysisKind::Schema, ['schema' => invoiceSchema()]);

    $outline = Tarmac::outline($parse);
    $schema = Tarmac::suggestSchema($parse);

    $again = app(SettleAnalysisAction::class)->execute($outline, AnalysisStatus::Failed, failure: 'Too late.');

    expect($again->status)->toBe(AnalysisStatus::Completed)
        ->and(collect(app(ListAnalysesAction::class)->execute($parse)->items())->pluck('uuid')->all())->toBe([$schema->uuid, $outline->uuid])
        ->and(collect(app(ListAnalysesAction::class)->execute($parse, new ListAnalysesData(AnalysisKind::Outline))->items())->pluck('uuid')->all())->toBe([$outline->uuid])
        ->and(app(ShowAnalysisAction::class)->execute($schema->fresh())->relationLoaded('parse'))->toBeTrue();
});
