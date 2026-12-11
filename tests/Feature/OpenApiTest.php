<?php

declare(strict_types=1);

use Dedoc\Scramble\ScrambleServiceProvider;
use Illuminate\Support\Facades\Artisan;
use Workbench\App\Providers\WorkbenchServiceProvider;

/**
 * Boots Scramble and the workbench provider, which holds the one Scramble
 * configuration `composer client:generate` and this test both read.
 */
trait ExportsOpenApi
{
    /**
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [
            ...parent::getPackageProviders($app),
            ScrambleServiceProvider::class,
            WorkbenchServiceProvider::class,
        ];
    }
}

uses(ExportsOpenApi::class);

const TARMAC_OPENAPI_REGENERATE = 'openapi.json is out of date: run `composer client:generate` and commit the result.';

/**
 * @return array<string, mixed>
 */
function committedOpenApi(): array
{
    /** @var array<string, mixed> $document */
    $document = json_decode((string) file_get_contents(dirname(__DIR__, 2).'/openapi.json'), true, flags: JSON_THROW_ON_ERROR);

    return $document;
}

it('commits the document a fresh export gives', function (): void {
    $path = (string) tempnam(sys_get_temp_dir(), 'tarmac-openapi-');

    try {
        expect(Artisan::call('scramble:export', ['--path' => $path]))->toBe(0);

        /** @var array<string, mixed> $exported */
        $exported = json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
    } finally {
        @unlink($path);
    }

    expect($exported == committedOpenApi())->toBeTrue(TARMAC_OPENAPI_REGENERATE);
});

it('stamps the client with the document it was generated from', function (): void {
    $document = str_replace("\r\n", "\n", (string) file_get_contents(dirname(__DIR__, 2).'/openapi.json'));

    expect(trim((string) file_get_contents(dirname(__DIR__, 2).'/client/openapi.sha256')))->toBe(hash('sha256', $document), TARMAC_OPENAPI_REGENERATE);
});

it('documents every route, with paths relative to the prefix', function (): void {
    $document = committedOpenApi();
    $operations = 0;

    foreach ((array) $document['paths'] as $path => $methods) {
        expect($path)->not->toStartWith('/api');
        $operations += count(array_intersect(array_keys((array) $methods), ['get', 'post', 'patch', 'delete']));
    }

    // Tarmac's 15 operations and the history, which Keen serves.
    expect($operations)->toBe(16)
        ->and(array_keys((array) $document['paths']))->toContain('/history')
        ->and($document['info']['title'] ?? null)->toBe('Tarmac')
        ->and(array_keys((array) $document['components']['schemas']))->toContain('DocumentResource', 'ParseResource', 'ExtractionResource', 'AnalysisResource');
});

it('ships a built client', function (): void {
    $client = dirname(__DIR__, 2).'/client';

    expect($client.'/dist/index.js')->toBeFile()
        ->and($client.'/dist/index.d.ts')->toBeFile()
        ->and($client.'/src/schema.d.ts')->toBeFile()
        ->and((string) file_get_contents($client.'/src/index.ts'))->toContain('createTarmacClient');
});
