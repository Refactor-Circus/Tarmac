<?php

declare(strict_types=1);

use RefactorCircus\Tarmac\Tarmac;

it('resolves the singleton', function () {
    expect(app(Tarmac::class))->toBeInstanceOf(Tarmac::class);
});

it('returns the same instance from the container', function () {
    expect(app(Tarmac::class))->toBe(app(Tarmac::class));
});

it('merges the package config', function () {
    expect(config('tarmac.placeholder'))->toBe('default');
});

it('registers the artisan command', function () {
    $this->artisan('tarmac:placeholder')
        ->expectsOutputToContain('Tarmac placeholder command executed.')
        ->assertSuccessful();
});
