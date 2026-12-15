<?php

use App\Jobs\PruneSnapshots;
use App\Models\Release;
use App\Models\Snapshot;
use App\ReleaseState;
use Illuminate\Support\Facades\Queue;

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
    Queue::fake([PruneSnapshots::class]);
    $release = Release::factory()->for(Snapshot::factory()->state(['repository' => 'nethsecurity']))->create(['percentage' => 5]);

    artisan('release:step')->assertSuccessful();

    expect($release->fresh()->percentage)->toBe(10);
    Queue::assertPushed(fn (PruneSnapshots $job): bool => $job->repository === 'nethsecurity');
});

it('completes a release reaching the last step', function () {
    travelTo(new DateTime('2026-12-15 02:00'));
    $release = Release::factory()->for(Snapshot::factory()->state(['repository' => 'nethsecurity']))->create(['percentage' => 50]);

    artisan('release:step')->assertSuccessful();

    expect($release->fresh()->state)->toBe(ReleaseState::COMPLETE);
});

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
