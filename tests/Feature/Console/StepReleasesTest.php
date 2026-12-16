<?php

use App\Models\Release;
use App\Models\Snapshot;
use App\ReleaseState;

use function Pest\Laravel\artisan;
use function Pest\Laravel\travelTo;

beforeEach(function () {
    config(['repositories.repositories' => [
        'nethsecurity' => [
            'upstream_prefix' => 'stable',
            'exclude_versions' => [],
            'keep_versions' => 2,
            'rollout' => ['steps' => [5, 10, 25, 50, 100], 'nights' => ['tue', 'wed', 'thu']],
        ],
    ]]);
});

it('moves a rolling release to its next step on a rollout night', function () {
    travelTo(new DateTime('2026-12-15 02:00'));
    $release = Release::factory()->for(Snapshot::factory()->state(['repository' => 'nethsecurity']))->create(['percentage' => 5]);

    artisan('release:step')->assertSuccessful();

    expect($release->fresh()->percentage)->toBe(10);
});

it('completes a release reaching the last step', function () {
    travelTo(new DateTime('2026-12-15 02:00'));
    $release = Release::factory()->for(Snapshot::factory()->state(['repository' => 'nethsecurity']))->create(['percentage' => 50]);

    artisan('release:step')->assertSuccessful();

    expect($release->fresh()->state)->toBe(ReleaseState::COMPLETE);
});

it('starts the waiting release at the first step when nothing is rolling', function () {
    travelTo(new DateTime('2026-12-15 02:00'));
    $release = Release::factory()->waiting()->for(Snapshot::factory()->state(['repository' => 'nethsecurity']))->create();

    artisan('release:step')->assertSuccessful();

    $release->refresh();
    expect($release->state)->toBe(ReleaseState::ROLLING)
        ->and($release->percentage)->toBe(5);
});

it('keeps the waiting release waiting while another one rolls', function (string $state) {
    travelTo(new DateTime('2026-12-15 02:00'));
    Release::factory()->for(Snapshot::factory()->state(['repository' => 'nethsecurity']))->create(['percentage' => 5, 'state' => $state]);
    $waiting = Release::factory()->waiting()->for(Snapshot::factory()->state(['repository' => 'nethsecurity']))->create();

    artisan('release:step')->assertSuccessful();

    expect($waiting->fresh()->state)->toBe(ReleaseState::WAITING);
})->with(['rolling', 'held']);

it('does not move a release outside the rollout nights', function () {
    travelTo(new DateTime('2026-12-14 02:00'));
    $release = Release::factory()->for(Snapshot::factory()->state(['repository' => 'nethsecurity']))->create(['percentage' => 5]);

    artisan('release:step')->assertSuccessful();

    expect($release->fresh()->percentage)->toBe(5);
});

it('does not move a held release', function () {
    travelTo(new DateTime('2026-12-15 02:00'));
    $release = Release::factory()->held()->for(Snapshot::factory()->state(['repository' => 'nethsecurity']))->create(['percentage' => 5]);

    artisan('release:step')->assertSuccessful();

    expect($release->fresh()->percentage)->toBe(5);
});
