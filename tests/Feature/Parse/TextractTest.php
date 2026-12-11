<?php

declare(strict_types=1);

use RefactorCircus\Tarmac\Domains\Parse\Contracts\TextractClient;
use RefactorCircus\Tarmac\Domains\Parse\Enums\BlockType;
use RefactorCircus\Tarmac\Domains\Parse\Enums\Grounding;
use RefactorCircus\Tarmac\Domains\Parse\Enums\ParseStatus;
use RefactorCircus\Tarmac\Domains\Parse\Exceptions\ParserException;
use RefactorCircus\Tarmac\Domains\Parse\Services\TextractBlocks;
use RefactorCircus\Tarmac\Facades\Tarmac;

/**
 * One Textract block.
 *
 * @param  array{0: float, 1: float, 2: float, 3: float}  $box  left, top, width, height
 * @param  list<string>  $children
 * @param  array<string, mixed>  $more
 * @return array<string, mixed>
 */
function textractBlock(string $id, string $type, array $box, float $confidence = 99.0, array $children = [], array $more = [], int $page = 1): array
{
    return [
        'Id' => $id,
        'BlockType' => $type,
        'Page' => $page,
        'Confidence' => $confidence,
        'Geometry' => ['BoundingBox' => ['Left' => $box[0], 'Top' => $box[1], 'Width' => $box[2], 'Height' => $box[3]]],
        'Relationships' => $children === [] ? [] : [['Type' => 'CHILD', 'Ids' => $children]],
    ] + $more;
}

/**
 * A page as Textract answers with LAYOUT and TABLES: a title, a paragraph
 * of two lines, a list of two items, a table and a page number.
 *
 * @return list<array<string, mixed>>
 */
function textractPage(): array
{
    return [
        textractBlock('page', 'PAGE', [0, 0, 1, 1]),
        textractBlock('l1', 'LINE', [0.1, 0.05, 0.4, 0.04], 99.5, more: ['Text' => 'Purchase Order 77']),
        textractBlock('l2', 'LINE', [0.1, 0.15, 0.8, 0.02], 97.0, more: ['Text' => 'Ship to Seclock,']),
        textractBlock('l3', 'LINE', [0.1, 0.17, 0.8, 0.02], 62.0, more: ['Text' => '100 Dan Road']),
        textractBlock('l4', 'LINE', [0.1, 0.25, 0.5, 0.02], 95.0, more: ['Text' => '- Net 30']),
        textractBlock('l5', 'LINE', [0.1, 0.27, 0.5, 0.02], 94.0, more: ['Text' => '- FOB origin']),
        textractBlock('l6', 'LINE', [0.45, 0.95, 0.1, 0.02], 99.0, more: ['Text' => '1']),
        textractBlock('w1', 'WORD', [0.1, 0.4, 0.1, 0.02], more: ['Text' => 'SKU']),
        textractBlock('w2', 'WORD', [0.5, 0.4, 0.1, 0.02], more: ['Text' => 'Qty']),
        textractBlock('w3', 'WORD', [0.1, 0.43, 0.1, 0.02], more: ['Text' => 'L9080']),
        textractBlock('w4', 'WORD', [0.2, 0.43, 0.1, 0.02], more: ['Text' => '626|RH']),
        textractBlock('w5', 'WORD', [0.5, 0.43, 0.1, 0.02], more: ['Text' => '2']),
        textractBlock('c11', 'CELL', [0.1, 0.4, 0.4, 0.03], children: ['w1'], more: ['RowIndex' => 1, 'ColumnIndex' => 1]),
        textractBlock('c12', 'CELL', [0.5, 0.4, 0.4, 0.03], children: ['w2'], more: ['RowIndex' => 1, 'ColumnIndex' => 2]),
        textractBlock('c21', 'CELL', [0.1, 0.43, 0.4, 0.03], children: ['w3', 'w4'], more: ['RowIndex' => 2, 'ColumnIndex' => 1]),
        textractBlock('c22', 'CELL', [0.5, 0.43, 0.4, 0.03], children: ['w5'], more: ['RowIndex' => 2, 'ColumnIndex' => 2]),
        textractBlock('t1', 'TABLE', [0.1, 0.4, 0.8, 0.06], 91.0, ['c11', 'c12', 'c21', 'c22']),
        textractBlock('y1', 'LAYOUT_TITLE', [0.1, 0.05, 0.4, 0.04], 90.0, ['l1']),
        textractBlock('y2', 'LAYOUT_TEXT', [0.1, 0.15, 0.8, 0.04], 88.0, ['l2', 'l3']),
        textractBlock('y3', 'LAYOUT_LIST', [0.1, 0.25, 0.5, 0.04], 85.0, ['y3a', 'y3b']),
        textractBlock('y3a', 'LAYOUT_TEXT', [0.1, 0.25, 0.5, 0.02], 85.0, ['l4']),
        textractBlock('y3b', 'LAYOUT_TEXT', [0.1, 0.27, 0.5, 0.02], 85.0, ['l5']),
        textractBlock('y4', 'LAYOUT_TABLE', [0.09, 0.39, 0.82, 0.08], 93.0, []),
        textractBlock('y5', 'LAYOUT_PAGE_NUMBER', [0.45, 0.95, 0.1, 0.02], 80.0, ['l6']),
    ];
}

/**
 * A Textract that answers with the given blocks, and records what it was asked.
 */
function fakeTextract(array $blocks, int $pending = 0): TextractClient
{
    $client = new class($blocks, $pending) implements TextractClient
    {
        /** @var list<array<string, mixed>> */
        public array $calls = [];

        public function __construct(private array $blocks, private int $pending) {}

        public function analyze(string $bytes, array $features): array
        {
            $this->calls[] = ['analyze', strlen($bytes), $features];

            return $this->blocks;
        }

        public function start(string $bucket, string $key, array $features): string
        {
            $this->calls[] = ['start', $bucket, $key, $features];

            return 'job-1';
        }

        public function result(string $job): ?array
        {
            $this->calls[] = ['result', $job];

            return $this->pending-- > 0 ? null : $this->blocks;
        }
    };

    app()->instance(TextractClient::class, $client);

    return $client;
}

it('turns Textract layout into blocks, in reading order', function (): void {
    $parsed = (new TextractBlocks)->map(textractPage());

    expect($parsed->pages)->toBe(1)
        ->and(array_map(fn ($block): array => [$block->type, $block->text], $parsed->blocks))->toBe([
            [BlockType::Title, 'Purchase Order 77'],
            [BlockType::Text, "Ship to Seclock,\n100 Dan Road"],
            [BlockType::List, "- Net 30\n- FOB origin"],
            [BlockType::Table, "| SKU | Qty |\n| --- | --- |\n| L9080 626\\|RH | 2 |"],
            [BlockType::Footer, '1'],
        ]);
});

it('keeps Textract\'s boxes, and the confidence of the least certain line', function (): void {
    $blocks = (new TextractBlocks)->map(textractPage())->blocks;

    expect($blocks[0]->box?->toArray())->toBe(['left' => 0.1, 'top' => 0.05, 'width' => 0.4, 'height' => 0.04])
        ->and($blocks[0]->confidence)->toBe(0.995)
        ->and($blocks[1]->confidence)->toBe(0.62)
        ->and($blocks[3]->confidence)->toBe(0.91)
        ->and(array_unique(array_map(fn ($block): string => $block->grounding->value, $blocks)))->toBe([Grounding::Measured->value]);
});

it('falls back to lines and tables when Textract was not asked for layout', function (): void {
    $withoutLayout = array_values(array_filter(textractPage(), fn (array $block): bool => ! str_starts_with($block['BlockType'], 'LAYOUT_')));

    $blocks = (new TextractBlocks)->map($withoutLayout)->blocks;

    expect(array_map(fn ($block): string => $block->type->value, $blocks))->toBe(['text', 'text', 'text', 'text', 'text', 'table', 'text'])
        ->and($blocks[5]->text)->toStartWith('| SKU | Qty |');
});

it('counts the pages Textract read', function (): void {
    $parsed = (new TextractBlocks)->map([
        textractBlock('a', 'LINE', [0.1, 0.1, 0.5, 0.02], more: ['Text' => 'Page one']),
        textractBlock('b', 'LINE', [0.1, 0.1, 0.5, 0.02], more: ['Text' => 'Page three'], page: 3),
    ]);

    expect($parsed->pages)->toBe(3)
        ->and($parsed->usage)->toBe(['pages' => 3])
        ->and($parsed->blocks[1]->page)->toBe(3);
});

it('analyses an image at once', function (): void {
    $client = fakeTextract(textractPage());

    $parse = Tarmac::parse(document(name: 'scan.png', bytes: png()), 'textract');

    expect($parse->status)->toBe(ParseStatus::Completed)
        ->and($parse->blocks)->toHaveCount(5)
        ->and($parse->blocks[1]->confidence)->toBe(0.62)
        ->and($client->calls)->toBe([['analyze', strlen(png()), ['LAYOUT', 'TABLES']]]);
});

it('analyses a PDF from S3 in the background, and polls for it', function (): void {
    config()->set('filesystems.disks.documents', ['driver' => 's3', 'bucket' => 'seclock-docs', 'root' => 'uploads']);

    $client = fakeTextract(textractPage(), pending: 2);

    $document = document();
    $parse = Tarmac::parse($document, 'textract');

    expect($parse->status)->toBe(ParseStatus::Completed)
        ->and($parse->blocks)->toHaveCount(5)
        ->and($client->calls)->toBe([
            ['start', 'seclock-docs', 'uploads/'.$document->path, ['LAYOUT', 'TABLES']],
            ['result', 'job-1'],
            ['result', 'job-1'],
            ['result', 'job-1'],
        ]);
});

it('fails a PDF that is not on an s3 disk, saying what to change', function (): void {
    fakeTextract(textractPage());

    $parse = Tarmac::parse(document(), 'textract');

    expect($parse->status)->toBe(ParseStatus::Failed)
        ->and($parse->failure)->toContain('reads the document from S3')
        ->toContain('[documents]');
});

it('fails the parse when the Textract job fails', function (): void {
    config()->set('filesystems.disks.documents', ['driver' => 's3', 'bucket' => 'seclock-docs']);

    app()->instance(TextractClient::class, new class implements TextractClient
    {
        public function analyze(string $bytes, array $features): array
        {
            return [];
        }

        public function start(string $bucket, string $key, array $features): string
        {
            return 'job-9';
        }

        public function result(string $job): ?array
        {
            throw ParserException::forFailedJob('Textract', $job, 'The document is encrypted.');
        }
    });

    $parse = Tarmac::parse(document(), 'textract');

    expect($parse->status)->toBe(ParseStatus::Failed)
        ->and($parse->failure)->toContain('Textract job [job-9] failed: The document is encrypted.');
});
