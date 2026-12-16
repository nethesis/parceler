<?php

use App\Models\Release;
use App\Models\Snapshot;
use App\ReleaseState;

use function Pest\Laravel\artisan;

it('rolls back the rolling release to the last complete one', function () {
    $complete = Release::factory()->complete()->create();
    $rolling = Release::factory()->create([
        'snapshot_id' => Snapshot::factory()->create(['repository' => $complete->repository]),
        'percentage' => 25,
    ]);

    artisan("release:rollback $complete->repository")->assertSuccessful();

    expect($rolling->fresh()->state)->toBe(ReleaseState::ROLLED_BACK)
        ->and(Release::pathFor($complete->repository, 'NETH-1'))->toBe($complete->snapshot->path);
});

it('fails when there is no rolling or held release', function () {
    $release = Release::factory()->complete()->create();

    artisan("release:rollback $release->repository")->assertFailed();

    expect($release->fresh()->state)->toBe(ReleaseState::COMPLETE);
});
