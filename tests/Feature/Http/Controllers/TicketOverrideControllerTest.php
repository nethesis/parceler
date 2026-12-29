<?php

use App\Models\Release;
use App\Models\TicketOverride;
use App\Models\User;
use App\ReleaseState;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\delete;
use function Pest\Laravel\get;
use function Pest\Laravel\getJson;
use function Pest\Laravel\post;
use function Pest\Laravel\put;
use function Pest\Laravel\withoutVite;

beforeEach(function () {
    withoutVite();
});

it('requires signing in', function () {
    $override = TicketOverride::factory()->create(['ticket' => 10]);

    get('/tickets')->assertRedirect('/login');
    post('/tickets', ['system_id' => 'NETH-1', 'ticket' => 0])->assertRedirect('/login');
    put("/tickets/$override->id", ['ticket' => 0])->assertRedirect('/login');
    delete("/tickets/$override->id")->assertRedirect('/login');

    expect(TicketOverride::pluck('ticket')->all())->toBe([10]);
});

it('lists the tickets, newest first', function () {
    $first = TicketOverride::factory()->create(['system_id' => 'NETH-1', 'ticket' => 0]);
    $second = TicketOverride::factory()->create(['system_id' => 'NETH-2', 'fqdn' => 'fw.example.com', 'organization' => 'ACME', 'ticket' => 99, 'description' => 'Main office']);

    actingAs(User::factory()->create())->get('/tickets')->assertInertia(fn (Assert $page) => $page
        ->component('Tickets')
        ->where('tickets.total', 2)
        ->where('tickets.data', [
            ['id' => $second->id, 'system_id' => 'NETH-2', 'fqdn' => 'fw.example.com', 'organization' => 'ACME', 'ticket' => 99, 'description' => 'Main office'],
            ['id' => $first->id, 'system_id' => 'NETH-1', 'fqdn' => null, 'organization' => null, 'ticket' => 0, 'description' => null],
        ]));
});

it('paginates the tickets', function () {
    TicketOverride::factory()->count(6)->create();

    actingAs(User::factory()->create())->get('/tickets?per_page=5&page=2')->assertInertia(fn (Assert $page) => $page
        ->has('tickets.data', 1)
        ->where('tickets.total', 6)
        ->where('tickets.current_page', 2)
        ->where('tickets.per_page', 5));
});

it('redirects a page past the last one to the last one', function (int $tickets, int $lastPage) {
    TicketOverride::factory()->count($tickets)->create(['description' => 'Main office']);

    actingAs(User::factory()->create())->get('/tickets?search=main&per_page=5&page=3')
        ->assertRedirectToRoute('tickets.index', ['search' => 'main', 'per_page' => 5, 'page' => $lastPage]);
})->with([
    'last ticket of a page deleted' => [10, 2],
    'no tickets left' => [0, 1],
]);

it('searches the system key, FQDN, organization and description', function (string $search, array $systemIds) {
    TicketOverride::factory()->create(['system_id' => 'NETH-1', 'description' => 'Main office']);
    TicketOverride::factory()->create(['system_id' => 'NETH-2', 'description' => 'Replaces neth-1']);
    TicketOverride::factory()->create(['system_id' => 'NETH-3', 'fqdn' => 'fw.example.com', 'organization' => 'ACME']);

    actingAs(User::factory()->create())->get('/tickets?search='.urlencode($search))->assertInertia(fn (Assert $page) => $page
        ->where('filters', ['search' => $search, 'organizations' => []])
        ->where('tickets.total', count($systemIds))
        ->where('tickets.data', fn ($tickets) => $tickets->pluck('system_id')->all() === $systemIds));
})->with([
    'system key' => ['NETH-3', ['NETH-3']],
    'part of an FQDN, any case' => ['FW.EX', ['NETH-3']],
    'organization' => ['acme', ['NETH-3']],
    'part of a description, any case' => ['OFFICE', ['NETH-1']],
    'both' => ['neth-1', ['NETH-2', 'NETH-1']],
    'nothing' => ['branch', []],
    'zero' => ['0', []],
]);

it('filters by organization and lists them all once', function () {
    TicketOverride::factory()->create(['system_id' => 'NETH-1', 'organization' => 'Umbrella']);
    TicketOverride::factory()->create(['system_id' => 'NETH-2', 'organization' => 'acme']);
    TicketOverride::factory()->create(['system_id' => 'NETH-3', 'organization' => 'acme', 'description' => 'Main office']);
    TicketOverride::factory()->create(['system_id' => 'NETH-4', 'organization' => 'acme branch']);
    TicketOverride::factory()->create(['system_id' => 'NETH-5']);
    $systemIds = fn (array $expected): Closure => fn ($tickets): bool => $tickets->pluck('system_id')->all() === $expected;
    actingAs(User::factory()->create());

    get('/tickets?organizations[]=acme&organizations[]=Umbrella')->assertInertia(fn (Assert $page) => $page
        ->where('tickets.data', $systemIds(['NETH-3', 'NETH-2', 'NETH-1']))
        ->where('organizations', ['acme', 'acme branch', 'Umbrella'])
        ->where('filters', ['search' => '', 'organizations' => ['acme', 'Umbrella']]));
    get('/tickets?organizations[]=acme&search=main')->assertInertia(fn (Assert $page) => $page
        ->where('tickets.data', $systemIds(['NETH-3'])));
});

it('rejects a search over 255 characters', function () {
    actingAs(User::factory()->create())->get('/tickets?search='.str_repeat('a', 256))->assertSessionHasErrors('search');
});

it('rejects an unlisted page size', function () {
    actingAs(User::factory()->create())->get('/tickets?per_page=1000')->assertSessionHasErrors('per_page');
});

it('returns the percentage of the rollout in progress', function (ReleaseState $state, ?int $expected) {
    Release::factory()->create(['percentage' => 25, 'state' => $state]);

    actingAs(User::factory()->create())->get('/tickets')->assertInertia(fn (Assert $page) => $page
        ->where('rolloutPercentage', $expected));
})->with([
    'rolling' => [ReleaseState::ROLLING, 25],
    'held' => [ReleaseState::HELD, 25],
    'waiting' => [ReleaseState::WAITING, null],
    'complete' => [ReleaseState::COMPLETE, null],
    'rolled back' => [ReleaseState::ROLLED_BACK, null],
]);

it('creates a ticket and leaves the filter and the page', function (int $ticket) {
    // caches that the machine has no ticket
    expect(TicketOverride::ticketFor('NETH-1'))->toBeNull();

    actingAs(User::factory()->create())->from('/tickets?search=NETH-2&page=2')
        ->post('/tickets', ['system_id' => 'NETH-1', 'ticket' => $ticket])
        ->assertRedirect('/tickets')
        ->assertInertiaFlash('toast', [
            'kind' => 'success',
            'title' => 'tickets.ticket_created',
            'description' => 'tickets.ticket_created_description',
            'params' => ['systemKey' => 'NETH-1'],
        ])
        ->assertSessionHasNoErrors();

    expect(TicketOverride::ticketFor('NETH-1'))->toBe($ticket);
})->with([0, 99]);

it('passes the system to look up to the page', function () {
    actingAs(User::factory()->create());

    get('/tickets')->assertInertia(fn (Assert $page) => $page->where('system', null));
    get('/tickets?system=NETH-1')->assertInertia(fn (Assert $page) => $page->where('system', 'NETH-1'));
});

it('looks up a system', function () {
    getJson('/tickets/lookup?system=NETH-1')->assertUnauthorized();

    actingAs(User::factory()->create());

    getJson('/tickets/lookup?system=NETH-1')->assertOk()->assertExactJson([
        'system_key' => 'NETH-1',
        'ticket' => null,
        'ticket_override' => null,
        'release' => null,
        'snapshot' => null,
    ]);
    getJson('/tickets/lookup')->assertJsonValidationErrorFor('system');
    getJson('/tickets/lookup?system='.str_repeat('a', 256))->assertJsonValidationErrorFor('system');
});

it('rejects a second ticket for the same machine', function () {
    TicketOverride::factory()->create(['system_id' => 'NETH-1', 'ticket' => 10]);

    actingAs(User::factory()->create())
        ->post('/tickets', ['system_id' => 'NETH-1', 'ticket' => 0])
        ->assertSessionHasErrors(['system_id' => 'This system key already has a ticket']);

    expect(TicketOverride::pluck('ticket')->all())->toBe([10]);
});

it('requires a system key and a ticket', function () {
    actingAs(User::factory()->create())->post('/tickets')->assertSessionHasErrors(['system_id', 'ticket']);
});

it('rejects a system key over 255 characters', function () {
    actingAs(User::factory()->create())
        ->post('/tickets', ['system_id' => str_repeat('a', 256), 'ticket' => 0])
        ->assertSessionHasErrors('system_id');
});

it('rejects a ticket outside 0-99', function (mixed $ticket) {
    $override = TicketOverride::factory()->create(['ticket' => 10]);
    actingAs(User::factory()->create());

    post('/tickets', ['system_id' => 'NETH-1', 'ticket' => $ticket])->assertSessionHasErrors('ticket');
    put("/tickets/$override->id", ['ticket' => $ticket])->assertSessionHasErrors('ticket');

    expect(TicketOverride::pluck('ticket')->all())->toBe([10]);
})->with([-1, 100, 'first']);

it('changes only the ticket of a machine', function () {
    $override = TicketOverride::factory()->create(['system_id' => 'NETH-1', 'ticket' => 10]);
    expect(TicketOverride::ticketFor('NETH-1'))->toBe(10);

    actingAs(User::factory()->create())->from('/tickets')
        ->put("/tickets/$override->id", ['system_id' => 'NETH-2', 'ticket' => 0])
        ->assertRedirect('/tickets')
        ->assertInertiaFlash('toast', [
            'kind' => 'success',
            'title' => 'tickets.ticket_updated',
            'description' => 'tickets.ticket_updated_description',
            'params' => ['systemKey' => 'NETH-1'],
        ]);

    expect(TicketOverride::ticketFor('NETH-1'))->toBe(0);
    expect(TicketOverride::ticketFor('NETH-2'))->toBeNull();
});

it('saves, changes and clears the description', function () {
    actingAs(User::factory()->create());

    post('/tickets', ['system_id' => 'NETH-1', 'ticket' => 0, 'description' => 'Main office'])->assertSessionHasNoErrors();
    $override = TicketOverride::sole();
    expect($override->description)->toBe('Main office');

    put("/tickets/$override->id", ['ticket' => 0, 'description' => 'Branch office'])->assertSessionHasNoErrors();
    expect($override->refresh()->description)->toBe('Branch office');

    put("/tickets/$override->id", ['ticket' => 0, 'description' => ''])->assertSessionHasNoErrors();
    expect($override->refresh()->description)->toBeNull();
});

it('rejects a description over 255 characters', function () {
    $override = TicketOverride::factory()->create();
    actingAs(User::factory()->create());
    $description = str_repeat('a', 256);

    post('/tickets', ['system_id' => 'NETH-1', 'ticket' => 0, 'description' => $description])->assertSessionHasErrors('description');
    put("/tickets/$override->id", ['ticket' => 0, 'description' => $description])->assertSessionHasErrors('description');
});

it('deletes the ticket of a machine', function () {
    $override = TicketOverride::factory()->create(['system_id' => 'NETH-1', 'ticket' => 10]);
    expect(TicketOverride::ticketFor('NETH-1'))->toBe(10);

    actingAs(User::factory()->create())->from('/tickets')
        ->delete("/tickets/$override->id")
        ->assertRedirect('/tickets')
        ->assertInertiaFlash('toast', [
            'kind' => 'success',
            'title' => 'tickets.ticket_deleted',
            'description' => 'tickets.ticket_deleted_description',
            'params' => ['systemKey' => 'NETH-1'],
        ]);

    expect(TicketOverride::ticketFor('NETH-1'))->toBeNull();
});
