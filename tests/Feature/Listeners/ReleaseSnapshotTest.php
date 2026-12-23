<?php

use App\Events\SnapshotReady;
use App\Models\Release;
use App\Models\Snapshot;
use App\ReleaseState;

it('completes the first snapshot of a repository at once', function () {
    $snapshot = Snapshot::factory()->create();

    SnapshotReady::dispatch($snapshot);

    $release = Release::sole();
    expect($release->snapshot_id)->toBe($snapshot->id)
        ->and($release->state)->toBe(ReleaseState::COMPLETE)
        ->and($release->percentage)->toBe(100);
});

it('makes the next snapshot wait', function () {
    $complete = Release::factory()->complete()->create();
    $snapshot = Snapshot::factory()->create(['repository' => $complete->repository]);

    SnapshotReady::dispatch($snapshot);

    $waiting = Release::query()->waiting($complete->repository)->sole();
    expect($waiting->snapshot_id)->toBe($snapshot->id)
        ->and($waiting->percentage)->toBe(0);
});

it('puts a newer snapshot in place of the waiting one', function () {
    $complete = Release::factory()->complete()->create();
    $waiting = Release::factory()->waiting()->create([
        'snapshot_id' => Snapshot::factory()->create(['repository' => $complete->repository]),
    ]);
    $snapshot = Snapshot::factory()->create(['repository' => $complete->repository]);

    SnapshotReady::dispatch($snapshot);

    expect($waiting->fresh()->snapshot_id)->toBe($snapshot->id)
        ->and(Release::count())->toBe(2);
});
