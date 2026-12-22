<?php

use App\Models\Release;
use App\Models\Snapshot;
use App\Models\User;
use App\ReleaseState;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\travelTo;
use function Pest\Laravel\withoutVite;

beforeEach(function () {
    withoutVite();
    config(['repositories.repositories' => [
        'nethsecurity' => ['rollout' => ['steps' => [5, 10, 25, 50, 100], 'nights' => ['tue', 'wed', 'thu']]],
    ]]);
    // a Wednesday
    travelTo(Carbon::parse('2026-12-09 10:00'));
});

function releasePulledAt(string $date, ReleaseState $state, int $percentage): Release
{
    return Release::factory()
        ->for(Snapshot::factory()->create(['repository' => 'nethsecurity', 'started_at' => Carbon::parse($date)]))
        ->create(['state' => $state, 'percentage' => $percentage]);
}

it('shows the rolling release, its next step and the waiting release', function () {
    releasePulledAt('2026-12-08 00:00', ReleaseState::ROLLING, 10);
    releasePulledAt('2026-12-09 00:00', ReleaseState::WAITING, 0);

    actingAs(User::factory()->create())->get('/dashboard')->assertInertia(fn (Assert $page) => $page
        ->component('Dashboard')
        ->where('rollout', ['pulled_at' => '2026-12-08T00:00:00', 'status' => 'rolling', 'percentage' => 10])
        ->where('nextStep', ['percentage' => 25, 'at' => '2026-12-10T02:00:00'])
        ->where('waiting', ['pulled_at' => '2026-12-09T00:00:00']));
});

it('has no next step while the release is held', function () {
    releasePulledAt('2026-12-08 00:00', ReleaseState::HELD, 10);
    releasePulledAt('2026-12-09 00:00', ReleaseState::WAITING, 0);

    actingAs(User::factory()->create())->get('/dashboard')->assertInertia(fn (Assert $page) => $page
        ->where('rollout.status', 'held')
        ->where('nextStep', null)
        ->where('waiting', ['pulled_at' => '2026-12-09T00:00:00']));
});

it('starts the waiting release next when the last rollout ended', function (ReleaseState $state) {
    releasePulledAt('2026-12-08 00:00', $state, 100);
    releasePulledAt('2026-12-09 00:00', ReleaseState::WAITING, 0);

    actingAs(User::factory()->create())->get('/dashboard')->assertInertia(fn (Assert $page) => $page
        ->where('rollout.status', $state->value)
        ->where('nextStep.percentage', 5));
})->with([ReleaseState::COMPLETE, ReleaseState::ROLLED_BACK]);

it('has no next step when nothing is rolling or waiting', function () {
    releasePulledAt('2026-12-08 00:00', ReleaseState::COMPLETE, 100);

    actingAs(User::factory()->create())->get('/dashboard')->assertInertia(fn (Assert $page) => $page
        ->where('nextStep', null)
        ->where('waiting', null));
});

it('schedules the next step on the first rollout night still to come', function (string $now, string $at) {
    travelTo(Carbon::parse($now));
    releasePulledAt('2026-12-08 00:00', ReleaseState::ROLLING, 5);

    actingAs(User::factory()->create())->get('/dashboard')->assertInertia(fn (Assert $page) => $page
        ->where('nextStep.at', $at));
})->with([
    'later the same night' => ['2026-12-09 01:00', '2026-12-09T02:00:00'],
    'the night after' => ['2026-12-09 02:00', '2026-12-10T02:00:00'],
    'the week after' => ['2026-12-10 10:00', '2026-12-15T02:00:00'],
]);

it('has no next step for a repository no longer configured', function () {
    config(['repositories.repositories' => []]);
    releasePulledAt('2026-12-08 00:00', ReleaseState::ROLLING, 5);

    actingAs(User::factory()->create())->get('/dashboard')->assertInertia(fn (Assert $page) => $page
        ->where('rollout.percentage', 5)
        ->where('nextStep', null));
});

it('has nothing to show before the first release', function () {
    actingAs(User::factory()->create())->get('/dashboard')->assertInertia(fn (Assert $page) => $page
        ->where('rollout', null)
        ->where('nextStep', null)
        ->where('waiting', null));
});
