<?php

declare(strict_types=1);

/**
 * @return array<string, mixed>
 */
function composerManifest(): array
{
    /** @var array<string, mixed> $manifest */
    $manifest = json_decode((string) file_get_contents(dirname(__DIR__, 2).'/composer.json'), true, flags: JSON_THROW_ON_ERROR);

    return $manifest;
}

it('requires what it stands on and nothing else', function (): void {
    // CI's matrix pins the framework and adds Testbench to `require` before
    // it installs, so the framework's constraint and that entry are its own.
    $require = (array) composerManifest()['require'];
    unset($require['orchestra/testbench']);

    expect(array_keys($require))->toBe(['php', 'laravel/ai', 'laravel/framework', 'laravel/mcp', 'laravel/passport', 'refactor-circus/cortex', 'refactor-circus/impex', 'refactor-circus/keen', 'refactor-circus/keystone']);
});

it('only suggests the aws sdk, which the textract parser alone needs', function (): void {
    expect((array) composerManifest()['require'])->not->toHaveKey('aws/aws-sdk-php')
        ->and((array) composerManifest()['suggest'])->toHaveKey('aws/aws-sdk-php')
        ->and((array) composerManifest()['require-dev'])->toHaveKey('aws/aws-sdk-php');
});

it('names atrium nowhere', function (string $section): void {
    expect((array) (composerManifest()[$section] ?? []))->not->toHaveKey('refactor-circus/atrium');
})->with(['require', 'require-dev', 'suggest', 'conflict']);

it('installs its suite packages from their repositories', function (): void {
    $urls = array_map(fn (mixed $repository): string => (string) ((array) $repository)['url'], (array) composerManifest()['repositories']);

    expect($urls)->toBe([
        'https://github.com/Refactor-Circus/Keystone.git',
        'https://github.com/Refactor-Circus/Cortex.git',
        'https://github.com/Refactor-Circus/Impex.git',
        'https://github.com/Refactor-Circus/Keen.git',
        'https://github.com/Refactor-Circus/Ringside.git',
        'https://github.com/Refactor-Circus/Standards.git',
    ]);
});

it('runs the suite gate with composer test', function (): void {
    $scripts = (array) composerManifest()['scripts'];

    expect(array_values((array) $scripts['test']))->toBe(['@analyse', '@lint:check', '@test:types', '@test:unit'])
        ->and($scripts)->toHaveKeys(['local:install', 'local:update']);
});

it('declares only its built front-end module in extra.atrium', function (): void {
    expect((array) ((array) composerManifest()['extra'])['atrium'])->toBe([
        'key' => 'tarmac',
        'integration' => 'dist/atrium/integration.json',
        'scripts' => ['dist/atrium/atrium.js'],
        'styles' => ['dist/atrium/atrium.css'],
    ]);
});
