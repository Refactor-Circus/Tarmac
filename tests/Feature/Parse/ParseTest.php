<?php

declare(strict_types=1);

use Illuminate\Validation\ValidationException;
use RefactorCircus\Impex\Domains\Run\Enums\RunStatus;
use RefactorCircus\Impex\Domains\Run\Models\RunModel;
use RefactorCircus\Tarmac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Tarmac\Domains\Parse\Actions\ListParsesAction;
use RefactorCircus\Tarmac\Domains\Parse\Actions\SettleParseAction;
use RefactorCircus\Tarmac\Domains\Parse\Actions\ShowParseAction;
use RefactorCircus\Tarmac\Domains\Parse\Contracts\Parser;
use RefactorCircus\Tarmac\Domains\Parse\Enums\BlockType;
use RefactorCircus\Tarmac\Domains\Parse\Enums\Grounding;
use RefactorCircus\Tarmac\Domains\Parse\Enums\ParseStatus;
use RefactorCircus\Tarmac\Domains\Parse\Exceptions\ParserException;
use RefactorCircus\Tarmac\Domains\Parse\Support\Box;
use RefactorCircus\Tarmac\Domains\Parse\Support\ParsedBlock;
use RefactorCircus\Tarmac\Domains\Parse\Support\ParsedDocument;
use RefactorCircus\Tarmac\Domains\Parse\Support\PendingParse;
use RefactorCircus\Tarmac\Facades\Tarmac;
use RefactorCircus\Tarmac\Support\FlowRunner;

/**
 * A two-page document as a parser reads it.
 */
function twoPages(): ParsedDocument
{
    return new ParsedDocument(2, [
        new ParsedBlock(1, BlockType::Header, 'ACME Ltd - page 1', new Box(0.1, 0.01, 0.8, 0.03), Grounding::Measured, 0.99),
        new ParsedBlock(1, BlockType::Title, "Invoice\n1234", new Box(0.1, 0.1, 0.5, 0.05), Grounding::Measured, 0.98),
        new ParsedBlock(1, BlockType::Text, 'Bill to: Acme', new Box(0.1, 0.2, 0.4, 0.04), Grounding::Measured, 0.97),
        new ParsedBlock(2, BlockType::Table, "| SKU | Qty |\n| --- | --- |\n| L9080 | 2 |", new Box(0.1, 0.1, 0.8, 0.2), Grounding::Measured, 0.91),
        new ParsedBlock(2, BlockType::Figure, '', null, Grounding::Estimated),
    ], ['pages' => 2]);
}

it('reads a document into blocks, through an Impex run', function (): void {
    $parser = Tarmac::fakeParser(twoPages());

    $parse = Tarmac::parse($document = document());

    $parser->assertParsed(fn (DocumentModel $parsed): bool => $parsed->is($document));

    $run = RunModel::query()->where('flow', FlowRunner::PARSE)->sole();

    expect($parse->status)->toBe(ParseStatus::Completed)
        ->and($parse->parser)->toBe('fake')
        ->and($parse->page_count)->toBe(2)
        ->and($parse->usage)->toBe(['pages' => 2])
        ->and($parse->failure)->toBeNull()
        ->and($parse->finished_at)->not->toBeNull()
        ->and($run->status)->toBe(RunStatus::Completed)
        ->and($run->tags)->toBe(['tarmac_parse' => $parse->uuid]);
});

it('gives each block the reference an extraction cites, counted per page', function (): void {
    Tarmac::fakeParser(twoPages());

    $blocks = Tarmac::parse(document())->blocks;

    expect($blocks->pluck('reference')->all())->toBe(['p1-b1', 'p1-b2', 'p1-b3', 'p2-b1', 'p2-b2'])
        ->and($blocks->pluck('position')->all())->toBe([1, 2, 3, 4, 5])
        ->and($blocks[1]->type)->toBe(BlockType::Title)
        ->and($blocks[1]->level)->toBeNull()
        ->and($blocks[1]->box()?->toArray())->toBe(['left' => 0.1, 'top' => 0.1, 'width' => 0.5, 'height' => 0.05])
        ->and($blocks[1]->grounding)->toBe(Grounding::Measured)
        ->and($blocks[1]->confidence)->toBe(0.98)
        ->and($blocks[4]->box())->toBeNull()
        ->and($blocks[4]->confidence)->toBeNull();
});

it('writes the parse as Markdown, a page at a time, without running headers', function (): void {
    Tarmac::fakeParser(twoPages());

    expect(Tarmac::parse(document())->markdown)->toBe(implode("\n\n", [
        '<!-- page 1 -->',
        '# Invoice 1234',
        'Bill to: Acme',
        '<!-- page 2 -->',
        "| SKU | Qty |\n| --- | --- |\n| L9080 | 2 |",
        '*Figure*',
    ]));
});

it('writes a heading with a level as that many marks', function (): void {
    Tarmac::fakeParser(new ParsedDocument(1, [
        new ParsedBlock(1, BlockType::Title, 'Catalog', level: 1),
        new ParsedBlock(1, BlockType::Heading, 'Locks', level: 2),
        new ParsedBlock(1, BlockType::Heading, 'Mortise locks', level: 3),
        new ParsedBlock(1, BlockType::Heading, 'Exits'),
        new ParsedBlock(1, BlockType::Text, 'Not a heading', level: 2),
        new ParsedBlock(1, BlockType::Heading, 'Too deep', level: 7),
    ]));

    $this->actingAs($owner = user());
    $parse = Tarmac::parse(document($owner));
    $shown = $this->getJson(route('tarmac.parses.show', $parse->uuid))->assertOk()->json('data.blocks');

    expect($parse->blocks->pluck('level')->all())->toBe([1, 2, 3, null, null, null])
        ->and(array_column($shown, 'level'))->toBe([1, 2, 3, null, null, null])
        ->and($parse->markdown)->toBe(implode("\n\n", [
            '<!-- page 1 -->', '# Catalog', '## Locks', '### Mortise locks', '## Exits', 'Not a heading', '## Too deep',
        ]));
});

it('gives each page\'s Markdown, for every page of the parse', function (): void {
    Tarmac::fakeParser(new ParsedDocument(4, [
        new ParsedBlock(1, BlockType::Header, 'ACME Ltd - page 1'),
        new ParsedBlock(1, BlockType::Title, 'Invoice 1234', level: 1),
        new ParsedBlock(1, BlockType::Text, 'Bill to: Acme'),
        new ParsedBlock(2, BlockType::Footer, 'Page 2'),
        new ParsedBlock(3, BlockType::Heading, 'Lines', level: 2),
        new ParsedBlock(3, BlockType::Figure, ''),
    ]));

    $parse = Tarmac::parse(document());

    expect($parse->pageMarkdown())->toBe([
        1 => "# Invoice 1234\n\nBill to: Acme",
        2 => '',
        3 => "## Lines\n\n*Figure*",
        4 => '',
    ]);
});

it('gives no page Markdown for a parse without blocks', function (): void {
    Tarmac::fakeParser(fn () => throw ParserException::forUnreadableAnswer('fake'));

    $parse = Tarmac::parse(document());

    expect($parse->status)->toBe(ParseStatus::Failed)
        ->and($parse->pageMarkdown())->toBe([]);
});

it('refuses a parser that is not configured', function (): void {
    expect(fn () => Tarmac::parse(document(), 'abbyy'))->toThrow(ValidationException::class, 'No parser [abbyy] is configured. There is: vision, textract, data-automation, landing-ai.');
});

it('reads with the parser a request names', function (): void {
    Tarmac::parsers()->extend('other', fn (): Parser => new class implements Parser
    {
        public function begin(DocumentModel $document): ParsedDocument|PendingParse
        {
            return new ParsedDocument(1, [new ParsedBlock(1, BlockType::Text, 'From the other parser.')]);
        }

        public function poll(DocumentModel $document, string $handle): ?ParsedDocument
        {
            return null;
        }
    });

    $parse = Tarmac::parse(document(), 'other');

    expect($parse->parser)->toBe('other')
        ->and($parse->blocks->sole()->text)->toBe('From the other parser.');
});

it('fails the parse, with the reason, when its parser fails', function (): void {
    Tarmac::fakeParser(fn () => throw ParserException::forUnreadableAnswer('fake'));

    $parse = Tarmac::parse(document());

    expect($parse->status)->toBe(ParseStatus::Failed)
        ->and($parse->failure)->toContain("The [fake] parser's model answered with no blocks.")
        ->and($parse->finished_at)->not->toBeNull()
        ->and($parse->blocks)->toBeEmpty()
        ->and(RunModel::query()->sole()->status)->toBe(RunStatus::Failed);
});

it('asks a parser working in the background until it answers', function (): void {
    Tarmac::fakeParser(['Invoice 1234'], polls: 3);

    $parse = Tarmac::parse(document());

    expect($parse->status)->toBe(ParseStatus::Completed)
        ->and($parse->blocks->sole()->text)->toBe('Invoice 1234')
        ->and(RunModel::query()->sole()->forwardSteps()->count())->toBeGreaterThanOrEqual(4);
});

it('gives up on a parser that never answers', function (): void {
    config()->set('tarmac.limits.poll_attempts', 2);

    Tarmac::fakeParser(['Invoice 1234'], polls: 50);

    $parse = Tarmac::parse(document());

    expect($parse->status)->toBe(ParseStatus::Failed)
        ->and($parse->failure)->toContain('after being asked 2 times');
});

it('never changes a settled parse', function (): void {
    Tarmac::fakeParser(['Invoice 1234']);

    $parse = Tarmac::parse(document());

    $again = app(SettleParseAction::class)->execute($parse, ParseStatus::Failed, failure: 'Too late.');

    expect($again->status)->toBe(ParseStatus::Completed)
        ->and($again->failure)->toBeNull()
        ->and($again->blocks)->toHaveCount(1);
});

it('lists the parses of a document, newest first, and shows one with its blocks', function (): void {
    Tarmac::fakeParser(['Invoice 1234']);

    $document = document();
    $first = Tarmac::parse($document);
    $second = Tarmac::parse($document);
    Tarmac::parse(document());

    $page = app(ListParsesAction::class)->execute($document);
    $shown = app(ShowParseAction::class)->execute($first->fresh());

    expect(collect($page->items())->pluck('uuid')->all())->toBe([$second->uuid, $first->uuid])
        ->and($shown->relationLoaded('blocks'))->toBeTrue()
        ->and($shown->relationLoaded('document'))->toBeTrue();
});

it('runs on the queue tarmac.flows names, when not told to run in the asking call', function (): void {
    config()->set('tarmac.flows', ['sync' => false, 'connection' => 'sync', 'queue' => 'documents']);

    Tarmac::fakeParser(['Invoice 1234']);

    $parse = Tarmac::parse(document());
    $run = RunModel::query()->sole();

    expect($run->queue)->toBe('documents')
        ->and($run->queue_connection)->toBe('sync')
        ->and($run->status)->toBe(RunStatus::Completed)
        ->and($parse->refresh()->status)->toBe(ParseStatus::Completed);
});

it('starts one run for a parse, however often it is asked to', function (): void {
    Tarmac::fakeParser(['Invoice 1234']);

    $parse = Tarmac::parse(document());

    app(FlowRunner::class)->start(FlowRunner::PARSE, $parse->uuid);

    expect(RunModel::query()->count())->toBe(1);
});
