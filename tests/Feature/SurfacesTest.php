<?php

declare(strict_types=1);

use Illuminate\Routing\Route;
use RefactorCircus\Tarmac\Mcp\TarmacServer;

it('serves exactly these routes', function (): void {
    $routes = [];

    foreach (app('router')->getRoutes()->getRoutesByName() as $name => $route) {
        /** @var Route $route */
        if (str_starts_with($name, 'tarmac.')) {
            $routes[$name] = implode('|', array_diff($route->methods(), ['HEAD'])).' '.$route->uri();
        }
    }

    ksort($routes);

    expect($routes)->toBe([
        'tarmac.analyses.index' => 'GET api/tarmac/parses/{parse}/analyses',
        'tarmac.analyses.outline' => 'POST api/tarmac/parses/{parse}/outlines',
        'tarmac.analyses.schema' => 'POST api/tarmac/parses/{parse}/schemas',
        'tarmac.analyses.show' => 'GET api/tarmac/analyses/{analysis}',
        'tarmac.analyses.split' => 'POST api/tarmac/parses/{parse}/splits',
        'tarmac.documents.destroy' => 'DELETE api/tarmac/documents/{document}',
        'tarmac.documents.index' => 'GET api/tarmac/documents',
        'tarmac.documents.show' => 'GET api/tarmac/documents/{document}',
        'tarmac.documents.store' => 'POST api/tarmac/documents',
        'tarmac.extractions.index' => 'GET api/tarmac/parses/{parse}/extractions',
        'tarmac.extractions.show' => 'GET api/tarmac/extractions/{extraction}',
        'tarmac.extractions.store' => 'POST api/tarmac/parses/{parse}/extractions',
        // Keen's, which Tarmac serves while tarmac.keen.history.routes is on.
        'tarmac.history.index' => 'GET api/tarmac/history',
        'tarmac.parses.index' => 'GET api/tarmac/documents/{document}/parses',
        'tarmac.parses.show' => 'GET api/tarmac/parses/{parse}',
        'tarmac.parses.store' => 'POST api/tarmac/documents/{document}/parses',
    ]);
});

it('serves exactly these tools', function (): void {
    $names = array_map(fn (string $tool): string => app($tool)->name(), TarmacServer::TOOLS);

    sort($names);

    expect($names)->toBe([
        'delete-document-tool', 'extract-fields-tool', 'list-analyses-tool', 'list-documents-tool', 'list-extractions-tool',
        'list-parses-tool', 'outline-parse-tool', 'parse-document-tool', 'show-analysis-tool', 'show-document-tool',
        'show-extraction-tool', 'show-parse-tool', 'split-parse-tool', 'store-document-tool', 'suggest-schema-tool',
    ]);
});

it('has no view, translation or atrium php', function (): void {
    $files = iterator_to_array(new RecursiveIteratorIterator(new RecursiveDirectoryIterator(dirname(__DIR__, 2).'/src', FilesystemIterator::SKIP_DOTS)));

    foreach ($files as $file) {
        expect((string) file_get_contents($file->getPathname()))->not->toContain('RefactorCircus\Atrium', $file->getPathname());
    }

    expect(dirname(__DIR__, 2).'/resources/views')->not->toBeDirectory()
        ->and(dirname(__DIR__, 2).'/lang')->not->toBeDirectory();
});
