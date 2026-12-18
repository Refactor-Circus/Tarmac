<?php

declare(strict_types=1);

use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Sleep;
use RefactorCircus\Tarmac\Domains\Parse\Enums\BlockType;
use RefactorCircus\Tarmac\Domains\Parse\Enums\Grounding;
use RefactorCircus\Tarmac\Domains\Parse\Enums\ParseStatus;
use RefactorCircus\Tarmac\Domains\Parse\Exceptions\ParserException;
use RefactorCircus\Tarmac\Domains\Parse\Services\LandingAiBlocks;
use RefactorCircus\Tarmac\Domains\Parse\Services\LandingAiParser;
use RefactorCircus\Tarmac\Facades\Tarmac;

const LANDING_AI_JOB = 'cmfx34ewm0000hyoqkh9dzd8n';

/**
 * A recorded-shape LandingAI response from tests/Fixtures/landing-ai, as
 * its OpenAPI document describes it.
 *
 * @return array<string, mixed>
 */
function landingAi(string $fixture): array
{
    return json_decode((string) file_get_contents(dirname(__DIR__, 2).'/Fixtures/landing-ai/'.$fixture.'.json'), true, flags: JSON_THROW_ON_ERROR);
}

beforeEach(function (): void {
    config()->set('tarmac.landing_ai.key', 'test-landing-key');
    config()->set('tarmac.landing_ai.retry.sleep_ms', 0);
    Http::preventStrayRequests();
    Sleep::fake();
});

it('ships the landing-ai parser and documents its settings', function (): void {
    expect(Tarmac::parsers()->for('landing-ai'))->toBeInstanceOf(LandingAiParser::class)
        ->and(array_keys((require dirname(__DIR__, 3).'/config/tarmac.php')['landing_ai']))
        ->toBe(['key', 'url', 'model', 'mode', 'sync_max_bytes', 'timeout', 'connect_timeout', 'retry']);
});

it('parses a small document at once, with one call and no polling', function (): void {
    Http::fake(['api.va.landing.ai/v1/ade/parse' => Http::response(landingAi('parse'))]);

    $document = document();
    $parse = Tarmac::parse($document, 'landing-ai');

    expect($parse->status)->toBe(ParseStatus::Completed)
        ->and($parse->page_count)->toBe(2)
        ->and($parse->blocks)->toHaveCount(6)
        ->and($parse->usage)->toBe(['pages' => 2]);

    Http::assertSentCount(1);
    Http::assertSent(function (Request $request) use ($document): bool {
        $parts = collect($request->data())->keyBy('name');

        return $request->method() === 'POST'
            && $request->url() === 'https://api.va.landing.ai/v1/ade/parse'
            && $request->header('Authorization') === ['Bearer test-landing-key']
            && $request->header('Accept') === ['application/json']
            && $request->isMultipart()
            && $parts->get('model')['contents'] === 'dpt-2-latest'
            && $parts->get('document')['filename'] === $document->name;
    });
});

it('turns LandingAI chunks into grounded blocks', function (): void {
    $parsed = (new LandingAiBlocks)->map(landingAi('parse'));

    expect($parsed->pages)->toBe(2)
        ->and(array_map(fn ($block): array => [$block->page, $block->type, $block->level, $block->text, $block->confidence], $parsed->blocks))->toBe([
            [1, BlockType::Heading, 1, 'Purchase Order 77', 0.98],
            [1, BlockType::Text, null, 'Ship to Acme, 1 Main St.', 0.71],
            [1, BlockType::Table, null, "| SKU | Qty |\n| --- | --- |\n| L9080 \\| 626 | 2 |", null],
            [1, BlockType::Footer, null, 'Page 1 of 2', 0.99],
            [2, BlockType::Figure, null, 'A bar chart of orders by month.', null],
            [2, BlockType::Header, null, 'ACME LOCKS — CONFIDENTIAL', 0.95],
        ])
        ->and($parsed->blocks[0]->box?->toArray())->toBe(['left' => 0.1, 'top' => 0.05, 'width' => 0.5, 'height' => 0.04])
        ->and(array_unique(array_map(fn ($block): string => $block->grounding->value, $parsed->blocks)))->toBe([Grounding::Measured->value]);
});

it('reads a heading\'s level from its Markdown marks, and leaves the marks out of its text', function (string $markdown, ?int $level, string $text): void {
    $response = landingAi('parse');
    $response['chunks'][0]['markdown'] = "<a id='1f6a2c1e-0b1d-4a57-9a43-6c1b8e0f2a01'></a>\n\n".$markdown;

    $heading = (new LandingAiBlocks)->map($response)->blocks[0];

    expect($heading->type)->toBe(BlockType::Heading)
        ->and($heading->level)->toBe($level)
        ->and($heading->text)->toBe($text);
})->with([
    'level 2' => ['## Terms and conditions', 2, 'Terms and conditions'],
    'level 6' => ['###### Note', 6, 'Note'],
    'no marks' => ['Terms', null, 'Terms'],
    'seven marks are not a heading mark' => ['####### Seven', null, '####### Seven'],
    'a mark without a space' => ['#hashtag', null, '#hashtag'],
]);

it('keeps the level a LandingAI heading had, and writes the parse\'s Markdown by it', function (): void {
    $response = landingAi('parse');
    $response['chunks'][0]['markdown'] = '### Purchase Order 77';
    Http::fake(['api.va.landing.ai/v1/ade/parse' => Http::response($response)]);

    $parse = Tarmac::parse(document(), 'landing-ai');

    expect($parse->blocks[0]->level)->toBe(3)
        ->and($parse->blocks[0]->text)->toBe('Purchase Order 77')
        ->and($parse->blocks[1]->level)->toBeNull()
        ->and($parse->markdown)->toStartWith("<!-- page 1 -->\n\n### Purchase Order 77\n\nShip to");
});

it('records the pages LandingAI could not read, and keeps the rest', function (): void {
    $response = landingAi('parse');
    $response['metadata']['failed_pages'] = [1];

    expect((new LandingAiBlocks)->map($response)->usage)->toBe(['pages' => 2, 'failed_pages' => 1]);
});

it('reads a large document as a parse job, polling until it completes', function (): void {
    config()->set('tarmac.landing_ai.sync_max_bytes', 10);

    Http::fake([
        'api.va.landing.ai/v1/ade/parse/jobs' => Http::response(landingAi('job-created'), 202),
        'api.va.landing.ai/v1/ade/parse/jobs/'.LANDING_AI_JOB => Http::sequence()
            ->push(landingAi('job-processing'))
            ->push(['status' => 'pending'] + landingAi('job-processing'))
            ->push(landingAi('job-completed')),
        'api.va.landing.ai/v1/ade/parse' => Http::response(status: 500),
    ]);

    $parse = Tarmac::parse(document(), 'landing-ai');

    expect($parse->status)->toBe(ParseStatus::Completed)
        ->and($parse->blocks)->toHaveCount(6);

    Http::assertSentCount(4);
    Http::assertNotSent(fn (Request $request): bool => $request->url() === 'https://api.va.landing.ai/v1/ade/parse');
    Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
        && $request->url() === 'https://api.va.landing.ai/v1/ade/parse/jobs'
        && collect($request->data())->firstWhere('name', 'model')['contents'] === 'dpt-2-latest');
});

it('reads every document as a parse job in async mode', function (): void {
    config()->set('tarmac.landing_ai.mode', 'async');

    Http::fake([
        'api.va.landing.ai/v1/ade/parse/jobs' => Http::response(landingAi('job-created'), 202),
        'api.va.landing.ai/v1/ade/parse/jobs/*' => Http::response(landingAi('job-completed')),
    ]);

    expect(Tarmac::parse(document(), 'landing-ai')->status)->toBe(ParseStatus::Completed);

    Http::assertSentCount(2);
});

it('turns to a parse job when LandingAI will not parse the document at once', function (int $status, array $body): void {
    Http::fake([
        'api.va.landing.ai/v1/ade/parse/jobs' => Http::response(landingAi('job-created'), 202),
        'api.va.landing.ai/v1/ade/parse/jobs/*' => Http::response(landingAi('job-completed')),
        'api.va.landing.ai/v1/ade/parse' => Http::response($body, $status),
    ]);

    expect(Tarmac::parse(document(), 'landing-ai')->status)->toBe(ParseStatus::Completed);

    Http::assertSentCount(3);
})->with([
    'over the page limit' => [422, ['detail' => 'Document has 312 pages; the page count must not exceed 100 for this endpoint.']],
    'too large a body' => [413, []],
]);

it('fails a sync-mode parse LandingAI will not read at once, and never starts a job', function (): void {
    config()->set('tarmac.landing_ai.mode', 'sync');

    Http::fake(['api.va.landing.ai/v1/ade/parse' => Http::response(['detail' => 'The page count must not exceed 100.'], 422)]);

    $parse = Tarmac::parse(document(), 'landing-ai');

    expect($parse->status)->toBe(ParseStatus::Failed)
        ->and($parse->failure)->toContain('LandingAI will not parse document [')
        ->and($parse->failure)->toContain('must not exceed 100');

    Http::assertSentCount(1);
});

it('reads a large job result from its output_url, without the API key', function (): void {
    config()->set('tarmac.landing_ai.mode', 'async');
    $output = landingAi('job-completed-output-url')['output_url'];

    Http::fake([
        'api.va.landing.ai/v1/ade/parse/jobs' => Http::response(landingAi('job-created'), 202),
        'api.va.landing.ai/v1/ade/parse/jobs/*' => Http::response(landingAi('job-completed-output-url')),
        'landingai-ade-output.s3.amazonaws.com/*' => Http::response(landingAi('parse')),
    ]);

    $parse = Tarmac::parse(document(), 'landing-ai');

    expect($parse->status)->toBe(ParseStatus::Completed)
        ->and($parse->blocks)->toHaveCount(6);

    Http::assertSent(fn (Request $request): bool => $request->url() === $output && ! $request->hasHeader('Authorization'));
});

it('fails the parse with what LandingAI says a job failed of', function (string $status, string $message): void {
    config()->set('tarmac.landing_ai.mode', 'async');

    Http::fake([
        'api.va.landing.ai/v1/ade/parse/jobs' => Http::response(landingAi('job-created'), 202),
        'api.va.landing.ai/v1/ade/parse/jobs/*' => Http::response(['status' => $status, 'failure_reason' => $status === 'failed' ? 'The document is password protected.' : null] + landingAi('job-failed')),
    ]);

    $parse = Tarmac::parse(document(), 'landing-ai');

    expect($parse->status)->toBe(ParseStatus::Failed)
        ->and($parse->failure)->toContain('LandingAI job ['.LANDING_AI_JOB.'] failed: '.$message);
})->with([
    'failed' => ['failed', 'The document is password protected.'],
    'cancelled' => ['cancelled', 'its status is cancelled.'],
]);

it('fails the parse, naming the setting, when there is no API key', function (): void {
    config()->set('tarmac.landing_ai.key', null);
    Http::fake();

    $parse = Tarmac::parse(document(), 'landing-ai');

    expect($parse->status)->toBe(ParseStatus::Failed)
        ->and($parse->failure)->toContain('tarmac.landing_ai.key');

    Http::assertNothingSent();
});

it('fails the parse when LandingAI cannot be reached or refuses, without leaking the key', function (Closure|array $response, string $message): void {
    Http::fake(['api.va.landing.ai/*' => is_array($response) ? Http::response(...$response) : $response]);

    $parse = Tarmac::parse(document(), 'landing-ai');

    expect($parse->status)->toBe(ParseStatus::Failed)
        ->and($parse->failure)->toContain($message)
        ->and($parse->failure)->not->toContain('test-landing-key');
})->with([
    'an unreachable host' => [fn (): Closure => Factory::failedConnection('cURL error 28: timed out'), 'LandingAI could not parse the document: cURL error 28'],
    'a refused key' => [[['detail' => 'Invalid API key.'], 401], 'LandingAI could not parse the document'],
    'a server error' => [[['detail' => 'Internal error.'], 500], 'LandingAI could not parse the document'],
    'a document it cannot read' => [[['detail' => 'Unsupported file type.'], 422], 'LandingAI could not parse the document'],
]);

it('tries a rate-limited call again, and gives up after the retries', function (int $limited, ParseStatus $status): void {
    config()->set('tarmac.landing_ai.retry.times', 2);

    $sequence = Http::sequence();

    for ($i = 0; $i < $limited; $i++) {
        $sequence->push(['detail' => 'Rate limit exceeded'], $i === 0 ? 429 : 503, $i === 0 ? ['Retry-After' => '3'] : []);
    }

    Http::fake(['api.va.landing.ai/v1/ade/parse' => $sequence->push(landingAi('parse'))]);

    expect(Tarmac::parse(document(), 'landing-ai')->status)->toBe($status);

    Http::assertSentCount(min($limited + 1, 3));
    Sleep::assertSlept(fn ($duration): bool => $duration->totalMilliseconds === 3000.0, 1);
})->with([
    'limited twice' => [2, ParseStatus::Completed],
    'limited three times' => [3, ParseStatus::Failed],
]);

it('fails the parse when the response holds no chunks', function (): void {
    Http::fake(['api.va.landing.ai/v1/ade/parse' => Http::response(['chunks' => []] + landingAi('parse'))]);

    expect(Tarmac::parse(document(), 'landing-ai')->failure)->toContain('holds no chunks');
});

it('reads a document it was given by path like an uploaded one', function (): void {
    config()->set('filesystems.disks.library', ['driver' => 'local', 'root' => storage_path('library')]);
    Storage::fake('library');
    Storage::disk('library')->put('catalogs/po.pdf', pdf('Purchase Order 77'));

    Http::fake(['api.va.landing.ai/v1/ade/parse' => Http::response(landingAi('parse'))]);

    $parse = Tarmac::parse(Tarmac::adopt('library', 'catalogs/po.pdf', 'po.pdf'), 'landing-ai');

    expect($parse->status)->toBe(ParseStatus::Completed)
        ->and($parse->markdown)->toContain('Purchase Order 77');

    Http::assertSent(fn (Request $request): bool => collect($request->data())->firstWhere('name', 'document')['filename'] === 'po.pdf');
});

it('wraps what LandingAI refuses in a ParserException', function (): void {
    Http::fake(['api.va.landing.ai/*' => Http::response(['detail' => 'Invalid API key.'], 401)]);

    expect(fn () => app(LandingAiParser::class)->begin(document()))->toThrow(ParserException::class, 'LandingAI could not parse the document');
});
