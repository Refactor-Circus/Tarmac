<?php

declare(strict_types=1);

use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Route;
use Laravel\Pennant\Feature;

it('defines a flag for each of its features', function (): void {
    expect(Feature::defined())->toContain('tarmac.api', 'tarmac.mcp', 'tarmac.history.api', 'tarmac.history.mcp', 'tarmac.cortex');
});

it('closes the api while its flag is off', function (): void {
    Feature::for(null)->deactivate('tarmac.api');
    Feature::for(null)->activate('tarmac.history.api');

    $route = Route::getRoutes()->getByName('tarmac.history.index');

    expect($route)->not->toBeNull();
    $this->actingAs(new User)->getJson('/'.$route?->uri())->assertNotFound()->assertJsonPath('message', 'Not found.');
});
