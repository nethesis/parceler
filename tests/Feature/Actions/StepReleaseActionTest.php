<?php

use App\Actions\StepReleaseAction;
use App\Models\Release;
use App\ReleaseState;

use function Pest\Laravel\travelTo;

beforeEach(function () {
    config(['repositories.repositories' => [
        'nethsecurity' => [
            'rollout' => ['steps' => [5, 10, 25, 50, 100], 'nights' => ['tue', 'wed', 'thu']],
        ],
    ]]);
});

it('returns the release moved to its next step', function () {
    travelTo(new DateTime('2026-12-15 02:00'));
    $release = Release::factory()->create(['repository' => 'nethsecurity', 'percentage' => 5]);

    $stepped = (new StepReleaseAction)->handle('nethsecurity');

    expect($stepped->is($release))->toBeTrue();
    expect($release->fresh()->percentage)->toBe(10);
});

it('completes a release reaching the last step', function () {
    travelTo(new DateTime('2026-12-15 02:00'));
    $release = Release::factory()->create(['repository' => 'nethsecurity', 'percentage' => 50]);

    (new StepReleaseAction)->handle('nethsecurity');

    expect($release->refresh()->percentage)->toBe(100)
        ->and($release->state)->toBe(ReleaseState::COMPLETE);
});

it('starts the waiting release at the first step when nothing is rolling', function () {
    travelTo(new DateTime('2026-12-15 02:00'));
    $release = Release::factory()->waiting()->create(['repository' => 'nethsecurity']);

    (new StepReleaseAction)->handle('nethsecurity');

    expect($release->refresh()->percentage)->toBe(5)
        ->and($release->state)->toBe(ReleaseState::ROLLING);
});

it('stops at 0% before the next steps when it is the first one', function () {
    config(['repositories.repositories.nethsecurity.rollout.steps' => [0, 5, 100]]);
    $release = Release::factory()->waiting()->create(['repository' => 'nethsecurity']);

    travelTo(new DateTime('2026-12-15 02:00'));
    (new StepReleaseAction)->handle('nethsecurity');

    expect($release->refresh()->percentage)->toBe(0)
        ->and($release->state)->toBe(ReleaseState::ROLLING);

    travelTo(new DateTime('2026-12-16 02:00'));
    (new StepReleaseAction)->handle('nethsecurity');

    expect($release->refresh()->percentage)->toBe(5);
});

it('keeps the waiting release waiting while another one rolls', function (string $state) {
    travelTo(new DateTime('2026-12-15 02:00'));
    Release::factory()->create(['repository' => 'nethsecurity', 'percentage' => 5, 'state' => $state]);
    $waiting = Release::factory()->waiting()->create(['repository' => 'nethsecurity']);

    (new StepReleaseAction)->handle('nethsecurity');

    expect($waiting->fresh()->state)->toBe(ReleaseState::WAITING);
})->with(['rolling', 'held']);

it('returns null when it moves nothing', function (string $date, string $state) {
    travelTo(new DateTime($date));
    $release = Release::factory()->create(['repository' => 'nethsecurity', 'percentage' => 5, 'state' => $state]);

    expect((new StepReleaseAction)->handle('nethsecurity'))->toBeNull();

    expect($release->fresh()->percentage)->toBe(5);
})->with([
    'not a rollout night' => ['2026-12-14 02:00', 'rolling'],
    'held release' => ['2026-12-15 02:00', 'held'],
    'nothing rolling or waiting' => ['2026-12-15 02:00', 'rolled_back'],
]);
