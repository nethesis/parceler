<?php

use App\Models\Release;
use App\Models\Snapshot;
use App\ReleaseState;

use function Pest\Laravel\artisan;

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

it('puts the waiting snapshot on the rolling release and restarts it from the first step', function (string $state) {
    $rolling = Release::factory()->for(Snapshot::factory()->state(['repository' => 'nethsecurity']))->create(['percentage' => 25, 'state' => $state]);
    $waiting = Release::factory()->waiting()->for(Snapshot::factory()->state(['repository' => 'nethsecurity']))->create();

    artisan('release:override nethsecurity')->assertSuccessful();

    $rolling->refresh();
    expect($rolling->snapshot_id)->toBe($waiting->snapshot_id)
        ->and($rolling->percentage)->toBe(5)
        ->and($rolling->state)->toBe(ReleaseState::ROLLING)
        ->and($waiting->fresh())->toBeNull();
})->with(['rolling', 'held']);

it('fails without a waiting release', function () {
    $rolling = Release::factory()->for(Snapshot::factory()->state(['repository' => 'nethsecurity']))->create(['percentage' => 25]);

    artisan('release:override nethsecurity')->assertFailed();

    expect($rolling->fresh()->percentage)->toBe(25);
});
