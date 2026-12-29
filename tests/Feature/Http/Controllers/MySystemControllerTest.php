<?php

use App\Models\Release;
use App\Models\TicketOverride;
use App\Models\User;
use App\Services\MySystems;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Mockery\MockInterface;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Laravel\partialMock;
use function Pest\Laravel\post;

/**
 * @return array<int, array{system_key: string, fqdn: string, organization: string}>
 */
function systemsToSave(int $count): array
{
    return array_map(fn (int $number): array => [
        'system_key' => "NETH-$number", 'fqdn' => "fw-$number.example.com", 'organization' => 'ACME',
    ], range(1, $count));
}

it('sends guests to the sign in page', function () {
    get('/tickets/systems')->assertRedirect('/login');
    get('/tickets/systems/organizations')->assertRedirect('/login');
    post('/tickets/systems')->assertRedirect('/login');
});

it('lists the systems with the ticket they already have', function () {
    Release::factory()->create(['percentage' => 25]);
    TicketOverride::factory()->create(['system_id' => 'NETH-2', 'ticket' => 0]);
    $system = ['name' => 'firewall', 'fqdn' => 'fw.example.com', 'organization' => 'ACME', 'version' => '8.7.1'];
    partialMock(MySystems::class, function (MockInterface $mock) use ($system) {
        $mock->shouldReceive('search')->once()->with('acme', ['org_1', 'org_2'], 3, 25)->andReturn([
            'data' => [['system_key' => 'NETH-1', ...$system], ['system_key' => 'NETH-2', ...$system]],
            'total' => 52,
        ]);
    });

    $organizations = [['id' => 'org_1', 'name' => 'ACME'], ['id' => 'org_2', 'name' => 'Umbrella']];
    $query = http_build_query(['search' => 'acme', 'organizations' => $organizations, 'page' => 3, 'per_page' => 25]);

    actingAs(User::factory()->create())->get("/tickets/systems?$query")->assertInertia(fn (Assert $page) => $page
        ->component('MySystems')
        ->where('systems', [
            'data' => [['system_key' => 'NETH-1', ...$system, 'ticket' => null], ['system_key' => 'NETH-2', ...$system, 'ticket' => 0]],
            'total' => 52,
            'current_page' => 3,
            'per_page' => 25,
        ])
        ->where('filters', ['search' => 'acme', 'organizations' => $organizations])
        ->where('rolloutPercentage', 25));
});

it('opens without systems when My fails', function (Closure $exception) {
    Exceptions::fake();
    $exception = $exception();
    partialMock(MySystems::class, function (MockInterface $mock) use ($exception) {
        $mock->shouldReceive('search')->once()->with(null, [], 1, 10)->andThrow($exception);
    });

    actingAs(User::factory()->create())->get('/tickets/systems')->assertInertia(fn (Assert $page) => $page
        ->component('MySystems')
        ->where('systems', null));
    Exceptions::assertReported($exception::class);
})->with([
    'no answer' => [fn () => new ConnectionException],
    'refused key' => [fn () => Http::failedRequest(status: 401)],
]);

it('rejects a wrong listing', function (string $query, string $field) {
    actingAs(User::factory()->create())->get("/tickets/systems?$query")->assertSessionHasErrors($field);
})->with([
    'page' => ['page=0', 'page'],
    'page size' => ['per_page=1000', 'per_page'],
    'search' => ['search='.str_repeat('a', 256), 'search'],
    'organization without a name' => ['organizations[0][id]=org_1', 'organizations.0.name'],
]);

it('searches the organizations', function () {
    $organizations = [['id' => 'org_1', 'name' => 'ACME', 'type' => 'reseller']];
    partialMock(MySystems::class, fn (MockInterface $mock) => $mock
        ->shouldReceive('organizations')->once()->with('acme')->andReturn($organizations));

    actingAs(User::factory()->create())->getJson('/tickets/systems/organizations?search=acme')
        ->assertOk()
        ->assertExactJson($organizations);
});

it('gives the ticket to the systems', function () {
    actingAs(User::factory()->create())
        ->post('/tickets/systems', ['systems' => systemsToSave(100), 'ticket' => '0', 'description' => 'Pilot group'])
        ->assertRedirect('/tickets')
        ->assertInertiaFlash('toast', [
            'kind' => 'success',
            'title' => 'tickets.tickets_created',
            'description' => 'tickets.tickets_created_description',
            'params' => ['count' => 100],
        ]);

    expect(TicketOverride::where(['ticket' => 0, 'organization' => 'ACME', 'description' => 'Pilot group'])->count())->toBe(100);
});

it('names the system that already has a ticket and saves none', function () {
    TicketOverride::factory()->create(['system_id' => 'NETH-2']);

    actingAs(User::factory()->create())
        ->post('/tickets/systems', ['systems' => systemsToSave(3), 'ticket' => 5])
        ->assertSessionHasErrors(['systems.1.system_key' => 'System NETH-2 already has a ticket']);

    expect(TicketOverride::count())->toBe(1);
});

it('rejects wrong values', function (array $values, string $field) {
    actingAs(User::factory()->create())
        ->post('/tickets/systems', ['systems' => systemsToSave(1), 'ticket' => 5, ...$values])
        ->assertSessionHasErrors($field);

    expect(TicketOverride::count())->toBe(0);
})->with([
    'no systems' => [['systems' => []], 'systems'],
    'more than 100 systems' => [fn () => ['systems' => systemsToSave(101)], 'systems'],
    'the same system twice' => [fn () => ['systems' => [...systemsToSave(1), ...systemsToSave(1)]], 'systems.0.system_key'],
    'no ticket' => [['ticket' => ''], 'ticket'],
    'ticket out of range' => [['ticket' => 100], 'ticket'],
    'long description' => [['description' => str_repeat('a', 256)], 'description'],
]);
