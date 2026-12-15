<?php

use App\Models\Release;
use App\Models\Snapshot;
use App\ReleaseState;

use function Pest\Laravel\artisan;

it('rolls back to the previous release', function () {
    $complete = Release::factory()->complete()->create();
    $rolling = Release::factory()->create([
        'repository' => $complete->repository,
        'snapshot_id' => Snapshot::factory()->create(['repository' => $complete->repository]),
        'previous_release_id' => $complete->id,
        'percentage' => 25,
    ]);

    artisan("release:rollback $complete->repository")->assertSuccessful();

    expect($rolling->fresh()->state)->toBe(ReleaseState::ROLLED_BACK)
        ->and(Release::pathFor($complete->repository, 'NETH-1'))->toBe($complete->snapshot->path);
});

it('fails for a release with nothing before it', function () {
    $release = Release::factory()->complete()->create();

    artisan("release:rollback $release->repository")->assertFailed();

    expect($release->fresh()->state)->toBe(ReleaseState::COMPLETE);
});
