<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use function Pest\Laravel\withHeaders;

it('reads the scheme and the client address forwarded by the proxy', function () {
    Route::get('/proxied', fn (Request $request): array => [
        'secure' => $request->secure(),
        'ip' => $request->ip(),
        'url' => url('/build/app.js'),
    ]);

    withHeaders([
        'X-Forwarded-Proto' => 'https',
        'X-Forwarded-For' => '203.0.113.7',
        'X-Forwarded-Port' => '443',
    ])
        ->withServerVariables(['REMOTE_ADDR' => '10.88.0.1'])
        ->get('/proxied')
        ->assertExactJson([
            'secure' => true,
            'ip' => '203.0.113.7',
            'url' => 'https://localhost/build/app.js',
        ]);
});
