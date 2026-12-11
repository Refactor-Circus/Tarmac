<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Storage;
use RefactorCircus\Tarmac\Domains\Parse\Contracts\DataAutomationClient;
use RefactorCircus\Tarmac\Domains\Parse\Enums\BlockType;
use RefactorCircus\Tarmac\Domains\Parse\Enums\Grounding;
use RefactorCircus\Tarmac\Domains\Parse\Enums\ParseStatus;
use RefactorCircus\Tarmac\Domains\Parse\Services\DataAutomationBlocks;
use RefactorCircus\Tarmac\Facades\Tarmac;

/**
 * The elements of a standard output, as the service documents them, out of order.
 *
 * @return list<array<string, mixed>>
 */
function automationElements(): array
{
    $at = fn (int $page, float $top): array => [['page_index' => $page, 'bounding_box' => ['left' => 0.1, 'top' => $top, 'width' => 0.8, 'height' => 0.05]]];

    return [
        ['id' => 'e3', 'type' => 'TABLE', 'reading_order' => 3, 'page_indices' => [0, 1], 'locations' => [...$at(0, 0.4), ...$at(1, 0.0)], 'representation' => ['markdown' => "| SKU | Qty |\n| --- | --- |\n| L9080 | 2 |", 'text' => "SKU \t Qty"], 'title' => 'Lines'],
        ['id' => 'e1', 'type' => 'TEXT', 'sub_type' => 'TITLE', 'reading_order' => 1, 'page_indices' => [0], 'locations' => $at(0, 0.05), 'representation' => ['text' => 'Purchase Order 77', 'markdown' => '# Purchase Order 77']],
        ['id' => 'e2', 'type' => 'TEXT', 'sub_type' => 'PARAGRAPH', 'reading_order' => 2, 'page_indices' => [0], 'locations' => $at(0, 0.15), 'representation' => ['text' => 'Ship to Seclock']],
        ['id' => 'e5', 'type' => 'FIGURE', 'sub_type' => 'CHART', 'reading_order' => 1, 'page_indices' => [1], 'locations' => $at(1, 0.5), 'title' => 'Orders by month', 'summary' => 'A bar chart.', 'representation' => ['text' => '']],
        ['id' => 'e4', 'type' => 'TEXT', 'sub_type' => 'PAGE_NUMBER', 'reading_order' => 4, 'page_indices' => [0], 'locations' => $at(0, 0.95), 'representation' => ['text' => '1']],
        ['id' => 'e6', 'type' => 'TEXT', 'sub_type' => 'PARAGRAPH', 'reading_order' => 5, 'page_indices' => [0], 'representation' => ['text' => '  ']],
    ];
}

/**
 * A Data Automation that is in progress `$pending` times, then answers with `$status`.
 */
function fakeDataAutomation(array $status, int $pending = 0): DataAutomationClient
{
    $client = new class($status, $pending) implements DataAutomationClient
    {
        /** @var list<array<int, string>> */
        public array $calls = [];

        public function __construct(private array $status, private int $pending) {}

        public function start(string $input, string $output): string
        {
            $this->calls[] = ['start', $input, $output];

            return 'arn:invocation/1';
        }

        public function status(string $invocation): array
        {
            $this->calls[] = ['status', $invocation];

            return $this->pending-- > 0 ? ['status' => 'InProgress', 'error' => null, 'output' => null] : $this->status;
        }
    };

    app()->instance(DataAutomationClient::class, $client);

    return $client;
}

it('turns the service\'s elements into blocks, in reading order', function (): void {
    $parsed = (new DataAutomationBlocks)->map(automationElements());

    expect($parsed->pages)->toBe(2)
        ->and(array_map(fn ($block): array => [$block->page, $block->type, $block->text], $parsed->blocks))->toBe([
            [1, BlockType::Title, 'Purchase Order 77'],
            [1, BlockType::Text, 'Ship to Seclock'],
            [1, BlockType::Table, "| SKU | Qty |\n| --- | --- |\n| L9080 | 2 |"],
            [1, BlockType::Footer, '1'],
            [2, BlockType::Figure, 'Orders by month A bar chart.'],
        ])
        ->and($parsed->blocks[0]->box?->toArray())->toBe(['left' => 0.1, 'top' => 0.05, 'width' => 0.8, 'height' => 0.05])
        ->and($parsed->blocks[0]->grounding)->toBe(Grounding::Measured)
        ->and($parsed->blocks[0]->confidence)->toBeNull();
});

it('processes a document from S3 to S3, polls, and reads the result back from the disk', function (): void {
    config()->set('filesystems.disks.documents', ['driver' => 's3', 'bucket' => 'seclock-docs', 'root' => 'uploads']);

    $document = document();
    $prefix = 'tarmac/data-automation/'.$document->uuid.'/job-1';

    Storage::disk('documents')->put($prefix.'/job_metadata.json', json_encode(['output_metadata' => [['segment_metadata' => [
        ['standard_output_path' => 's3://seclock-docs/uploads/'.$prefix.'/0/standard_output/0/result.json'],
    ]]]]));
    Storage::disk('documents')->put($prefix.'/0/standard_output/0/result.json', json_encode(['pages' => [[], []], 'elements' => automationElements()]));

    $client = fakeDataAutomation(['status' => 'Success', 'error' => null, 'output' => 's3://seclock-docs/uploads/'.$prefix.'/job_metadata.json'], pending: 1);

    $parse = Tarmac::parse($document, 'data-automation');

    expect($parse->status)->toBe(ParseStatus::Completed)
        ->and($parse->page_count)->toBe(2)
        ->and($parse->blocks)->toHaveCount(5)
        ->and($parse->blocks[2]->type)->toBe(BlockType::Table)
        ->and($client->calls)->toBe([
            ['start', 's3://seclock-docs/uploads/'.$document->path, 's3://seclock-docs/uploads/tarmac/data-automation/'.$document->uuid],
            ['status', 'arn:invocation/1'],
            ['status', 'arn:invocation/1'],
        ]);
});

it('fails the parse with what the service failed of', function (): void {
    config()->set('filesystems.disks.documents', ['driver' => 's3', 'bucket' => 'seclock-docs']);

    fakeDataAutomation(['status' => 'ClientError', 'error' => 'The file is password protected.', 'output' => null]);

    $parse = Tarmac::parse(document(), 'data-automation');

    expect($parse->status)->toBe(ParseStatus::Failed)
        ->and($parse->failure)->toContain('Bedrock Data Automation job [arn:invocation/1] failed: The file is password protected.');
});

it('fails the parse when the result cannot be read, or the document is not in S3', function (): void {
    fakeDataAutomation(['status' => 'Success', 'error' => null, 'output' => 's3://seclock-docs/nowhere']);

    expect(Tarmac::parse(document(), 'data-automation')->failure)->toContain('reads the document from S3');

    config()->set('filesystems.disks.documents', ['driver' => 's3', 'bucket' => 'seclock-docs']);

    expect(Tarmac::parse(document(), 'data-automation')->failure)->toContain('is not on the documents disk, or is not JSON');
});
