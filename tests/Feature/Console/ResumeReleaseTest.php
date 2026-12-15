<?php

use App\Models\Release;
use App\ReleaseState;

use function Pest\Laravel\artisan;

it('resumes the held release', function () {
    $release = Release::factory()->held()->create();

    artisan("release:resume $release->repository")->assertSuccessful();

    expect($release->fresh()->state)->toBe(ReleaseState::ROLLING);
});

it('fails when the current release is not held', function () {
    $release = Release::factory()->create();

    artisan("release:resume $release->repository")->assertFailed();

    expect($release->fresh()->state)->toBe(ReleaseState::ROLLING);
});
