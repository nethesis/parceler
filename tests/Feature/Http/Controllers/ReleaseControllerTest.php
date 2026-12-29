<?php

use App\Events\SnapshotReady;
use App\Models\Release;
use App\Models\Snapshot;
use App\Models\User;
use App\ReleaseState;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\artisan;
use function Pest\Laravel\get;
use function Pest\Laravel\post;
use function Pest\Laravel\travelTo;
use function Pest\Laravel\withoutVite;

beforeEach(function () {
    withoutVite();
    config(['repositories.repositories' => [
        'nethsecurity' => [
            'upstream_prefix' => 'stable',
            'exclude_versions' => [],
            'keep_versions' => 2,
            'rollout' => ['steps' => [5, 10, 25, 50, 100], 'nights' => ['tue', 'wed', 'thu']],
        ],
    ]]);
});

function pullSnapshot(string $date): Snapshot
{
    travelTo(Carbon::parse($date));
    $snapshot = Snapshot::factory()->create(['repository' => 'nethsecurity', 'started_at' => now()]);
    SnapshotReady::dispatch($snapshot);

    return $snapshot;
}

function runAt(string $date, string $command): void
{
    travelTo(Carbon::parse($date));
    artisan($command)->assertSuccessful();
}

function utc(string $date): string
{
    return Carbon::parse($date)->toISOString();
}

/**
 * One past release for each status, plus the complete, rolling and waiting ones in use.
 */
function releaseHistory(): void
{
    pullSnapshot('2026-12-01 00:00');              // complete
    pullSnapshot('2026-12-02 00:00');              // replaced while waiting
    pullSnapshot('2026-12-03 00:00');              // overridden at 5%
    runAt('2026-12-03 02:00', 'release:step');
    pullSnapshot('2026-12-04 00:00');              // rolled back at 25%
    runAt('2026-12-04 10:00', 'release:override nethsecurity');
    runAt('2026-12-05 10:00', 'release:push nethsecurity 25');
    runAt('2026-12-06 10:00', 'release:rollback nethsecurity');
    pullSnapshot('2026-12-07 00:00');              // complete, in use
    runAt('2026-12-08 02:00', 'release:step');
    runAt('2026-12-08 10:00', 'release:push nethsecurity');
    pullSnapshot('2026-12-09 00:00');              // rolling
    runAt('2026-12-09 02:00', 'release:step');
    pullSnapshot('2026-12-10 00:00');              // waiting
}

it('requires signing in', function () {
    get('/releases')->assertRedirect('/login');
});

it('lists how each past release ended, newest first, without the ones in use', function () {
    releaseHistory();

    actingAs(User::factory()->create())->get('/releases')->assertInertia(fn (Assert $page) => $page
        ->component('Releases')
        ->where('releases.total', 4)
        ->where('releases.data', fn ($releases) => $releases->map(fn ($release) => collect($release)->except('id')->all())->all() === [
            ['pulled_at' => utc('2026-12-04 00:00'), 'status' => 'rolled_back', 'percentage' => 25, 'ended_at' => utc('2026-12-06 10:00')],
            ['pulled_at' => utc('2026-12-03 00:00'), 'status' => 'overridden', 'percentage' => 5, 'ended_at' => utc('2026-12-04 10:00')],
            ['pulled_at' => utc('2026-12-02 00:00'), 'status' => 'replaced', 'percentage' => null, 'ended_at' => utc('2026-12-03 00:00')],
            ['pulled_at' => utc('2026-12-01 00:00'), 'status' => 'complete', 'percentage' => 100, 'ended_at' => utc('2026-12-01 00:00')],
        ]));
});

it('filters the past releases', function (string $query, array $pulledAt) {
    releaseHistory();

    actingAs(User::factory()->create())->get("/releases?$query")->assertInertia(fn (Assert $page) => $page
        ->where('releases.data', fn ($releases) => $releases->pluck('pulled_at')->all() === array_map(utc(...), $pulledAt)));
})->with([
    'complete' => ['statuses[]=complete', ['2026-12-01 00:00']],
    'rolled back' => ['statuses[]=rolled_back', ['2026-12-04 00:00']],
    'overridden' => ['statuses[]=overridden', ['2026-12-03 00:00']],
    'replaced' => ['statuses[]=replaced', ['2026-12-02 00:00']],
    'more statuses' => ['statuses[]=replaced&statuses[]=complete', ['2026-12-02 00:00', '2026-12-01 00:00']],
    'pull date, both days included' => ['from=2026-12-02&to=2026-12-03', ['2026-12-03 00:00', '2026-12-02 00:00']],
    'status and pull date' => ['statuses[]=complete&from=2026-12-02', []],
]);

it('shows a release replaced before its changes were recorded without an end date', function () {
    Snapshot::factory()->create();

    actingAs(User::factory()->create())->get('/releases')->assertInertia(fn (Assert $page) => $page
        ->where('releases.data.0.status', 'replaced')
        ->where('releases.data.0.ended_at', null));
});

it('filters by the days of the given timezone', function (string $timezone) {
    $firstMinute = Carbon::parse('2026-12-02 00:00', $timezone)->setTimezone(config('app.timezone'));
    Snapshot::factory()->create(['started_at' => $firstMinute->copy()->subMinute()]);
    $first = Snapshot::factory()->create(['started_at' => $firstMinute]);
    $last = Snapshot::factory()->create(['started_at' => $firstMinute->copy()->addDay()->subMinute()]);
    Snapshot::factory()->create(['started_at' => $firstMinute->copy()->addDay()]);

    actingAs(User::factory()->create())->get("/releases?from=2026-12-02&to=2026-12-02&timezone=$timezone")->assertInertia(fn (Assert $page) => $page
        ->where('releases.data', fn ($releases) => $releases->pluck('id')->all() === [$last->id, $first->id]));
})->with(['America/New_York', 'Europe/Rome']);

it('leaves out a snapshot still being pulled', function () {
    Snapshot::factory()->pulling()->create();

    actingAs(User::factory()->create())->get('/releases')->assertInertia(fn (Assert $page) => $page->where('releases.total', 0));
});

it('paginates the past releases', function () {
    Release::factory()->count(6)->create(['state' => ReleaseState::ROLLED_BACK]);

    actingAs(User::factory()->create())->get('/releases?per_page=5&page=2')->assertInertia(fn (Assert $page) => $page
        ->has('releases.data', 1)
        ->where('releases.total', 6)
        ->where('releases.current_page', 2)
        ->where('releases.per_page', 5));
});

it('rejects invalid filters', function (string $query, string $field) {
    actingAs(User::factory()->create())->get("/releases?$query")->assertSessionHasErrors($field);
})->with([
    'unknown status' => ['statuses[]=rolling', 'statuses.0'],
    'malformed date' => ['from=yesterday', 'from'],
    'unknown timezone' => ['timezone=Mars/Base', 'timezone'],
    'unlisted page size' => ['per_page=1000', 'per_page'],
]);

it('returns the progress of the rollout, whatever the filters', function () {
    releaseHistory();

    actingAs(User::factory()->create())->get('/releases?statuses[]=complete&to=2026-12-01')->assertInertia(fn (Assert $page) => $page
        ->where('rollout', [
            'repository' => 'nethsecurity',
            'pulled_at' => utc('2026-12-09 00:00'),
            'status' => 'rolling',
            'percentage' => 5,
            'steps' => [
                ['percentage' => 5, 'reached_at' => utc('2026-12-09 02:00')],
                ['percentage' => 10, 'reached_at' => null],
                ['percentage' => 25, 'reached_at' => null],
                ['percentage' => 50, 'reached_at' => null],
                ['percentage' => 100, 'reached_at' => null],
            ],
        ]));
});

it('adds a step for a release pushed to another percentage, reaching the ones it skipped', function () {
    releaseHistory();
    runAt('2026-12-11 10:00', 'release:push nethsecurity 30');

    actingAs(User::factory()->create())->get('/releases')->assertInertia(fn (Assert $page) => $page
        ->where('rollout.steps', fn ($steps) => $steps->pluck('reached_at', 'percentage')->all() === [
            5 => utc('2026-12-09 02:00'),
            10 => utc('2026-12-11 10:00'),
            25 => utc('2026-12-11 10:00'),
            30 => utc('2026-12-11 10:00'),
            50 => null,
            100 => null,
        ]));
});

it('tells a release overridden at 0% from one replaced while waiting', function () {
    config(['repositories.repositories.nethsecurity.rollout.steps' => [0, 5, 100]]);
    pullSnapshot('2026-12-01 00:00');              // complete, in use
    pullSnapshot('2026-12-02 00:00');              // replaced while waiting
    pullSnapshot('2026-12-03 00:00');              // overridden at 0%
    runAt('2026-12-03 02:00', 'release:step');
    pullSnapshot('2026-12-04 00:00');              // rolling
    runAt('2026-12-04 10:00', 'release:override nethsecurity');

    $user = User::factory()->create();
    actingAs($user)->get('/releases')->assertInertia(fn (Assert $page) => $page
        ->where('releases.data', fn ($releases) => $releases->map(fn ($release) => [$release['status'], $release['percentage']])->all() === [
            ['overridden', 0],
            ['replaced', null],
        ])
        ->where('rollout.steps', fn ($steps) => $steps->pluck('reached_at', 'percentage')->all() === [
            0 => utc('2026-12-04 10:00'),
            5 => null,
            100 => null,
        ]));
    actingAs($user)->get('/releases?statuses[]=overridden')->assertInertia(fn (Assert $page) => $page
        ->where('releases.data', fn ($releases) => $releases->pluck('pulled_at')->all() === [utc('2026-12-03 00:00')]));
    actingAs($user)->get('/releases?statuses[]=replaced')->assertInertia(fn (Assert $page) => $page
        ->where('releases.data', fn ($releases) => $releases->pluck('pulled_at')->all() === [utc('2026-12-02 00:00')]));
});

it('returns the last rollout when nothing is rolling out', function () {
    releaseHistory();
    runAt('2026-12-11 10:00', 'release:rollback nethsecurity');

    actingAs(User::factory()->create())->get('/releases')->assertInertia(fn (Assert $page) => $page
        ->where('rollout.pulled_at', utc('2026-12-09 00:00'))
        ->where('rollout.status', 'rolled_back')
        ->where('rollout.percentage', 5));
});

it('returns no rollout before the first release', function () {
    actingAs(User::factory()->create())->get('/releases')->assertInertia(fn (Assert $page) => $page->where('rollout', null));
});

it('requires signing in to change the rollout', function (string $action) {
    $release = Release::factory()->create(['repository' => 'nethsecurity']);

    post("/releases/nethsecurity/$action")->assertRedirect('/login');

    expect($release->refresh()->state)->toBe(ReleaseState::ROLLING);
})->with(['hold', 'resume', 'push', 'rollback', 'override']);

it('holds the rolling release', function () {
    $release = Release::factory()->create(['repository' => 'nethsecurity', 'percentage' => 25]);

    actingAs(User::factory()->create())->from('/releases?page=2')->post('/releases/nethsecurity/hold')
        ->assertRedirect('/releases?page=2')
        ->assertInertiaFlash('toast', [
            'kind' => 'success',
            'title' => 'releases.release_held',
            'description' => 'releases.release_held_description',
            'params' => ['percentage' => 25],
        ]);

    expect($release->refresh()->state)->toBe(ReleaseState::HELD);
});

it('resumes the held release', function () {
    $release = Release::factory()->held()->create(['repository' => 'nethsecurity']);

    actingAs(User::factory()->create())->from('/releases?page=2')->post('/releases/nethsecurity/resume')
        ->assertRedirect('/releases?page=2')
        ->assertInertiaFlash('toast.kind', 'success')
        ->assertInertiaFlash('toast.title', 'releases.release_resumed');

    expect($release->refresh()->state)->toBe(ReleaseState::ROLLING);
});

it('goes back with an error when the release completed in the meantime', function (string $action) {
    $release = Release::factory()->complete()->create(['repository' => 'nethsecurity']);

    actingAs(User::factory()->create())->from('/releases')->post("/releases/nethsecurity/$action", ['percentage' => 50])
        ->assertRedirect('/releases')
        ->assertInertiaFlash('toast.kind', 'error')
        ->assertInertiaFlash('toast.title', "releases.cannot_{$action}_release");

    expect($release->refresh()->state)->toBe(ReleaseState::COMPLETE);
})->with(['hold', 'resume', 'push', 'rollback', 'override']);

it('returns the waiting release with the step it starts from', function () {
    pullSnapshot('2026-12-01 00:00');
    pullSnapshot('2026-12-02 00:00');

    actingAs(User::factory()->create())->get('/releases')->assertInertia(fn (Assert $page) => $page
        ->where('waiting', ['pulled_at' => utc('2026-12-02 00:00'), 'first_step' => 5]));
});

it('returns no waiting release when there is none', function () {
    pullSnapshot('2026-12-01 00:00');

    actingAs(User::factory()->create())->get('/releases')->assertInertia(fn (Assert $page) => $page->where('waiting', null));
});

it('pushes the rolling release to the percentage', function () {
    $release = Release::factory()->create(['repository' => 'nethsecurity', 'percentage' => 25]);

    actingAs(User::factory()->create())->from('/releases?page=2')->post('/releases/nethsecurity/push', ['percentage' => '40'])
        ->assertRedirect('/releases?page=2')
        ->assertInertiaFlash('toast.kind', 'success')
        ->assertInertiaFlash('toast.params', ['percentage' => 40]);

    expect($release->refresh())
        ->state->toBe(ReleaseState::ROLLING)
        ->percentage->toBe(40);
});

it('goes back with an error when the release already reached the percentage', function () {
    $release = Release::factory()->create(['repository' => 'nethsecurity', 'percentage' => 25]);

    actingAs(User::factory()->create())->from('/releases')->post('/releases/nethsecurity/push', ['percentage' => 25])
        ->assertRedirect('/releases')
        ->assertInertiaFlash('toast.title', 'releases.cannot_push_release');

    expect($release->refresh()->percentage)->toBe(25);
});

it('refuses to push to an invalid percentage', function (mixed $percentage) {
    $release = Release::factory()->create(['repository' => 'nethsecurity', 'percentage' => 25]);

    actingAs(User::factory()->create())->post('/releases/nethsecurity/push', ['percentage' => $percentage])
        ->assertSessionHasErrors('percentage');

    expect($release->refresh()->percentage)->toBe(25);
})->with([null, 'half', 0, 101]);

it('rolls back the rolling release', function () {
    $release = Release::factory()->create(['repository' => 'nethsecurity', 'percentage' => 25]);

    actingAs(User::factory()->create())->from('/releases?page=2')->post('/releases/nethsecurity/rollback')
        ->assertRedirect('/releases?page=2')
        ->assertInertiaFlash('toast.kind', 'success')
        ->assertInertiaFlash('toast.title', 'releases.release_rolled_back');

    expect($release->refresh()->state)->toBe(ReleaseState::ROLLED_BACK);
});

it('overrides the rolling release with the waiting one', function () {
    $release = Release::factory()->create(['repository' => 'nethsecurity', 'percentage' => 25]);
    $waiting = Release::factory()->waiting()->create(['repository' => 'nethsecurity']);

    actingAs(User::factory()->create())->from('/releases?page=2')->post('/releases/nethsecurity/override')
        ->assertRedirect('/releases?page=2')
        ->assertInertiaFlash('toast.kind', 'success')
        ->assertInertiaFlash('toast.params', ['percentage' => 5]);

    expect($release->refresh())
        ->snapshot_id->toBe($waiting->snapshot_id)
        ->percentage->toBe(5);
});
