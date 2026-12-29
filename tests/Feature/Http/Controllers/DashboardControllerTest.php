<?php

use App\Actions\GetNextStepAction;
use App\Models\Release;
use App\Models\Snapshot;
use App\Models\User;
use App\ReleaseState;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Mockery\MockInterface;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\partialMock;
use function Pest\Laravel\withoutVite;

beforeEach(function () {
    withoutVite();
});

function releasePulledAt(string $date, ReleaseState $state, int $percentage): Release
{
    return Release::factory()
        ->for(Snapshot::factory()->create(['repository' => 'nethsecurity', 'started_at' => Carbon::parse($date)]))
        ->create(['state' => $state, 'percentage' => $percentage]);
}

it('shows the rolling release, its next step and the waiting release', function () {
    $rolling = releasePulledAt('2026-12-08 00:00', ReleaseState::ROLLING, 10);
    releasePulledAt('2026-12-09 00:00', ReleaseState::WAITING, 0);
    partialMock(GetNextStepAction::class, function (MockInterface $mock) use ($rolling) {
        $mock->expects('handle')->withArgs(fn (Release $release) => $release->is($rolling))
            ->andReturn(['percentage' => 25, 'at' => Carbon::parse('2026-12-10 02:00')]);
    });

    actingAs(User::factory()->create())->get('/dashboard')->assertInertia(fn (Assert $page) => $page
        ->component('Dashboard')
        ->where('rollout', ['pulled_at' => Carbon::parse('2026-12-08 00:00')->toISOString(), 'status' => 'rolling', 'percentage' => 10])
        ->where('nextStep', ['percentage' => 25, 'at' => Carbon::parse('2026-12-10 02:00')->toISOString()])
        ->where('waiting', ['pulled_at' => Carbon::parse('2026-12-09 00:00')->toISOString()]));
});

it('has no next step while the release is held', function () {
    releasePulledAt('2026-12-08 00:00', ReleaseState::HELD, 10);
    releasePulledAt('2026-12-09 00:00', ReleaseState::WAITING, 0);
    partialMock(GetNextStepAction::class, function (MockInterface $mock) {
        $mock->shouldNotReceive('handle');
    });

    actingAs(User::factory()->create())->get('/dashboard')->assertInertia(fn (Assert $page) => $page
        ->where('rollout.status', 'held')
        ->where('nextStep', null)
        ->where('waiting', ['pulled_at' => Carbon::parse('2026-12-09 00:00')->toISOString()]));
});

it('starts the waiting release next when the last rollout ended', function (ReleaseState $state) {
    releasePulledAt('2026-12-08 00:00', $state, 100);
    $waiting = releasePulledAt('2026-12-09 00:00', ReleaseState::WAITING, 0);
    partialMock(GetNextStepAction::class, function (MockInterface $mock) use ($waiting) {
        $mock->expects('handle')->withArgs(fn (Release $release) => $release->is($waiting))
            ->andReturn(['percentage' => 5, 'at' => Carbon::parse('2026-12-10 02:00')]);
    });

    actingAs(User::factory()->create())->get('/dashboard')->assertInertia(fn (Assert $page) => $page
        ->where('rollout.status', $state->value)
        ->where('nextStep.percentage', 5));
})->with([ReleaseState::COMPLETE, ReleaseState::ROLLED_BACK]);

it('has no next step when nothing is rolling or waiting', function () {
    releasePulledAt('2026-12-08 00:00', ReleaseState::COMPLETE, 100);
    partialMock(GetNextStepAction::class, function (MockInterface $mock) {
        $mock->shouldNotReceive('handle');
    });

    actingAs(User::factory()->create())->get('/dashboard')->assertInertia(fn (Assert $page) => $page
        ->where('nextStep', null)
        ->where('waiting', null));
});

it('has no next step when the action finds none', function () {
    releasePulledAt('2026-12-08 00:00', ReleaseState::ROLLING, 5);
    partialMock(GetNextStepAction::class, function (MockInterface $mock) {
        $mock->expects('handle')->andReturnNull();
    });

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
