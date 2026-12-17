<?php

use App\Models\Release;
use App\ReleaseState;

use function Pest\Laravel\artisan;

it('holds the rolling release', function () {
    $release = Release::factory()->create();

    artisan("release:hold $release->repository")->assertSuccessful();

    expect($release->fresh()->state)->toBe(ReleaseState::HELD);
});

it('fails when the current release is not rolling', function () {
    $release = Release::factory()->complete()->create();

    artisan("release:hold $release->repository")->assertFailed();

    expect($release->fresh()->state)->toBe(ReleaseState::COMPLETE);
});
