<?php

use App\Models\Release;
use App\Models\TicketOverride;
use App\Models\User;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Activitylog\Models\Activity;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\freezeSecond;
use function Pest\Laravel\get;
use function Pest\Laravel\post;
use function Pest\Laravel\withoutVite;

beforeEach(function () {
    withoutVite();
});

it('requires signing in', function () {
    get('/audit-log')->assertRedirect('/login');
});

it('lists what changed in a ticket, with the system key even after it is deleted', function () {
    freezeSecond();
    $user = User::factory()->create(['name' => 'Alice']);
    $ticket = TicketOverride::factory()->create(['system_id' => 'NETH-1', 'fqdn' => null, 'organization' => null, 'ticket' => 10, 'description' => null]);
    actingAs($user)->put("/tickets/$ticket->id", ['ticket' => 20, 'description' => null]);
    actingAs($user)->delete("/tickets/$ticket->id");

    actingAs($user)->get('/audit-log?types[]=tickets')->assertInertia(fn (Assert $page) => $page
        ->component('AuditLog')
        ->where('events.total', 3)
        ->where('events.data.0.event', 'ticket_deleted')
        ->where('events.data.0.subject', 'NETH-1')
        ->where('events.data.0.changes', [['field' => 'ticket', 'old' => 20]])
        ->where('events.data.1.date', now()->toISOString())
        ->where('events.data.1.user', 'Alice')
        ->where('events.data.1.event', 'ticket_updated')
        ->where('events.data.1.subject', 'NETH-1')
        ->where('events.data.1.changes', [['field' => 'ticket', 'old' => 10, 'new' => 20]])
        ->where('events.data.2.event', 'ticket_created')
        ->where('events.data.2.user', null)
        ->where('events.data.2.changes', [['field' => 'ticket', 'new' => 10]]));
});

it('lists the state and percentage of a release', function () {
    Release::factory()->create(['percentage' => 25]);

    actingAs(User::factory()->create())->get('/audit-log?types[]=releases')->assertInertia(fn (Assert $page) => $page
        ->where('events.data.0.event', 'release_changed')
        ->where('events.data.0.subject', null)
        ->where('events.data.0.changes', [['field' => 'state', 'new' => 'rolling'], ['field' => 'percentage', 'new' => 25]]));
});

it('keeps the name of a deleted user', function () {
    $alice = User::factory()->create(['name' => 'Alice']);
    $bob = User::factory()->create(['name' => 'Bob', 'email' => 'bob@example.com']);
    actingAs($bob)->post("/users/$alice->id/password-link");
    actingAs($alice)->delete("/users/$bob->id");

    actingAs($alice)->get('/audit-log')->assertInertia(fn (Assert $page) => $page
        ->where('events.data.0.event', 'user_deleted')
        ->where('events.data.0.subject', 'Bob')
        ->where('events.data.1.event', 'user_password_link_created')
        ->where('events.data.1.user', 'Bob')
        ->where('events.data.1.subject', 'Alice')
        ->where('users', [['id' => (string) $alice->id, 'name' => 'Alice'], ['id' => (string) $bob->id, 'name' => 'Bob']]));
});

it('shows the email of a failed sign-in', function () {
    post('/login', ['email' => 'alice@example.com', 'password' => 'wrong']);

    actingAs(User::factory()->create())->get('/audit-log?types[]=sign_ins')->assertInertia(fn (Assert $page) => $page
        ->where('events.total', 1)
        ->where('events.data.0.event', 'sign_in_failed')
        ->where('events.data.0.user', null)
        ->where('events.data.0.subject', 'alice@example.com'));
});

it('searches the systems, the companies, the descriptions, the users and the failed sign-ins', function (string $search, array $events) {
    $alice = User::factory()->create(['name' => 'Alice', 'email' => 'fox@example.com']);
    Activity::query()->delete();
    TicketOverride::factory()->create(['system_id' => 'NETH-1', 'fqdn' => 'fw.acme.com', 'organization' => 'ACME', 'description' => 'Sede di Forlì'])->delete();
    activity()->causedBy($alice)->event('signed_in')->log('signed_in');
    activity()->performedOn($alice)->event('password_changed')->log('password_changed');
    activity()->withProperties(['email' => 'mallory@example.com'])->event('sign_in_failed')->log('sign_in_failed');

    actingAs($alice)->get('/audit-log?'.http_build_query(['search' => $search]))->assertInertia(fn (Assert $page) => $page
        ->where('events.data', fn ($data) => $data->pluck('event')->all() === $events)
        ->where('filters.search', $search));
})->with([
    'system key' => ['neth-1', ['ticket_deleted', 'ticket_created']],
    'FQDN' => ['fw.acme', ['ticket_deleted', 'ticket_created']],
    'company' => ['ACME', ['ticket_deleted', 'ticket_created']],
    'description' => ['Forlì', ['ticket_deleted', 'ticket_created']],
    'user name' => ['alice', ['user_password_changed', 'signed_in']],
    'user email' => ['fox@', ['user_password_changed', 'signed_in']],
    'email of a failed sign-in' => ['mallory', ['sign_in_failed']],
    'name of a field' => ['organization', []],
]);

it('combines the filters', function () {
    [$alice, $bob] = User::factory()->count(2)->create();
    foreach ([$alice, $bob] as $user) {
        activity()->causedBy($user)->event('signed_in')->log('signed_in');
        activity()->causedBy($user)->performedOn($user)->event('password_changed')->log('password_changed');
    }

    actingAs($alice)->get("/audit-log?types[]=sign_ins&types[]=releases&users[]=$bob->id")->assertInertia(fn (Assert $page) => $page
        ->where('events.total', 1)
        ->where('events.data.0.event', 'signed_in')
        ->where('events.data.0.user', $bob->name)
        ->where('filters', ['search' => '', 'types' => ['sign_ins', 'releases'], 'users' => [(string) $bob->id], 'from' => null, 'to' => null]));
});

it('filters the automatic events, without the failed sign-ins', function () {
    $alice = User::factory()->create();
    $bob = User::factory()->create();
    Activity::query()->delete();
    TicketOverride::factory()->create();
    activity()->event('sign_in_failed')->log('sign_in_failed');
    activity()->causedBy($alice)->event('signed_in')->log('signed_in');
    activity()->causedBy($bob)->event('signed_out')->log('signed_out');

    actingAs($alice)->get('/audit-log?users[]=automatic')->assertInertia(fn (Assert $page) => $page
        ->where('events.data', fn ($data) => $data->pluck('event')->all() === ['ticket_created']));
    get("/audit-log?users[]=automatic&users[]=$alice->id")->assertInertia(fn (Assert $page) => $page
        ->where('events.data', fn ($data) => $data->pluck('event')->all() === ['signed_in', 'ticket_created']));
});

it('filters by the days of the given timezone', function (string $timezone) {
    $user = User::factory()->create();
    $firstMinute = Carbon::parse('2026-12-02 00:00', $timezone)->setTimezone(config('app.timezone'));
    activity()->createdAt($firstMinute->copy()->subMinute())->event('signed_in')->log('signed_in');
    $first = activity()->createdAt($firstMinute)->event('signed_in')->log('signed_in');
    $last = activity()->createdAt($firstMinute->copy()->addDay()->subMinute())->event('signed_in')->log('signed_in');
    activity()->createdAt($firstMinute->copy()->addDay())->event('signed_in')->log('signed_in');

    actingAs($user)->get("/audit-log?from=2026-12-02&to=2026-12-02&timezone=$timezone")->assertInertia(fn (Assert $page) => $page
        ->where('events.data', fn ($events) => $events->pluck('id')->all() === [$last->id, $first->id])
        ->where('filters.from', '2026-12-02')
        ->where('filters.to', '2026-12-02'));
})->with(['America/New_York', 'Europe/Rome']);

it('rejects an unknown filter', function (string $query, string $field) {
    actingAs(User::factory()->create())->get("/audit-log?$query")->assertSessionHasErrors($field);
})->with([
    ['types[]=unknown', 'types.0'],
    ['users[]=alice', 'users.0'],
    ['from=yesterday', 'from'],
    ['timezone=Mars/Base', 'timezone'],
    ['per_page=7', 'per_page'],
]);

it('paginates the events and redirects a page past the last one', function () {
    $user = User::factory()->create();
    Activity::query()->delete();
    foreach (range(1, 6) as $event) {
        activity()->event('signed_in')->log('signed_in');
    }

    actingAs($user)->get('/audit-log?per_page=5&page=2')->assertInertia(fn (Assert $page) => $page
        ->has('events.data', 1)
        ->where('events.total', 6)
        ->where('events.current_page', 2)
        ->where('events.per_page', 5));
    actingAs($user)->get('/audit-log?per_page=5&page=3')->assertRedirectToRoute('audit-log.index', ['per_page' => 5, 'page' => 2]);
});
