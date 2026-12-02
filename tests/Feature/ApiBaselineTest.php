<?php

use Illuminate\Support\Facades\Route;

it('rejects unauthenticated api user requests with json 401', function () {
    $this->getJson('/api/user')->assertUnauthorized();
});

it('does not register fortify web routes', function () {
    expect(Route::has('login'))->toBeFalse()
        ->and(Route::has('two-factor.login'))->toBeFalse();
});

it('allows the frontend origin through cors', function () {
    $this->withHeaders(['Origin' => 'http://localhost:3000'])
        ->getJson('/api/user')
        ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:3000');
});
