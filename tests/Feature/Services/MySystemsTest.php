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
            'fqdn' => '',
            'version' => '8.7.1',
            'system_key' => 'NETH-1',
            'notes' => 'private',
            'organization' => ['id' => 'org_1', 'name' => 'ACME', 'type' => 'customer'],
        ]],
        'pagination' => ['total_count' => 51],
    ]])]);

    expect($this->systems->search('acme', ['org_1', 'org_2'], 3, 25))->toBe([
        'data' => [['system_key' => 'NETH-1', 'name' => 'Main office', 'fqdn' => null, 'organization' => 'ACME', 'version' => '8.7.1']],
        'total' => 51,
    ]);
    Http::assertSent(fn (Request $request): bool => $request->hasHeader('Authorization', 'Bearer myk_key')
        && $request->url() === 'https://my.test/api/systems?type=nsec&search=acme&organization_id=org_1&organization_id=org_2&include_hierarchy=true&page=3&page_size=25&sort_by=fqdn');
});

it('leaves the search out when there is none', function () {
    Http::fake(['my.test/api/systems*' => Http::response(['data' => ['systems' => [], 'pagination' => ['total_count' => 0]]])]);

    expect($this->systems->search(null, [], 1, 10))->toBe(['data' => [], 'total' => 0]);
    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://my.test/api/systems?type=nsec&include_hierarchy=true&page=1&page_size=10&sort_by=fqdn');
});

it('searches the organizations', function () {
    Http::fake(['my.test/api/organizations*' => Http::response(['data' => ['organizations' => [
        ['id' => 'uuid', 'logto_id' => 'org_1', 'name' => 'ACME', 'description' => 'private', 'type' => 'reseller'],
    ]]])]);

    expect($this->systems->organizations('ac me'))->toBe([['id' => 'org_1', 'name' => 'ACME', 'type' => 'reseller']]);
    Http::assertSent(fn (Request $request): bool => $request->hasHeader('Authorization', 'Bearer myk_key')
        && $request->url() === 'https://my.test/api/organizations?type=distributor&type=reseller&type=customer&search=ac%20me&page_size=50&sort_by=name');
});

it('throws when My refuses the key', function () {
    Http::fake(['my.test/api/systems*' => Http::response(['message' => 'invalid api key'], 401)]);

    $this->systems->search(null, [], 1, 10);
})->throws(RequestException::class);

it('throws when My does not answer', function () {
    Http::fake(['my.test/api/systems*' => Http::failedConnection()]);

    $this->systems->search(null, [], 1, 10);
})->throws(ConnectionException::class);
