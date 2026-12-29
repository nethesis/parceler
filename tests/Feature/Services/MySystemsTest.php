<?php

use App\Services\MySystems;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    Http::preventStrayRequests();
    $this->systems = new MySystems('https://my.test/api', 'myk_key');
});

it('searches the NethSecurity systems and keeps only what is needed', function () {
    Http::fake(['my.test/api/systems*' => Http::response(['data' => [
        'systems' => [[
            'id' => 'sys_1',
            'name' => 'Main office',
            'version' => '8.7.1',
            'system_key' => 'NETH-1',
            'notes' => 'private',
            'organization' => ['id' => 'org_1', 'name' => 'ACME', 'type' => 'customer'],
        ]],
        'pagination' => ['total_count' => 51],
    ]])]);

    expect($this->systems->search('acme', 3, 25))->toBe([
        'data' => [['system_key' => 'NETH-1', 'name' => 'Main office', 'organization' => 'ACME', 'version' => '8.7.1']],
        'total' => 51,
    ]);
    Http::assertSent(fn (Request $request): bool => $request->hasHeader('Authorization', 'Bearer myk_key')
        && $request->url() === 'https://my.test/api/systems?type=nsec&search=acme&page=3&page_size=25&sort_by=name');
});

it('leaves the search out when there is none', function () {
    Http::fake(['my.test/api/systems*' => Http::response(['data' => ['systems' => [], 'pagination' => ['total_count' => 0]]])]);

    expect($this->systems->search(null, 1, 10))->toBe(['data' => [], 'total' => 0]);
    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://my.test/api/systems?type=nsec&page=1&page_size=10&sort_by=name');
});

it('throws when My refuses the key', function () {
    Http::fake(['my.test/api/systems*' => Http::response(['message' => 'invalid api key'], 401)]);

    $this->systems->search(null, 1, 10);
})->throws(RequestException::class);

it('throws when My does not answer', function () {
    Http::fake(['my.test/api/systems*' => Http::failedConnection()]);

    $this->systems->search(null, 1, 10);
})->throws(ConnectionException::class);
