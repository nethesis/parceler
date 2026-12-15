<?php

use App\Models\Release;
use App\ReleaseState;

use function Pest\Laravel\artisan;

it('completes the release when no percentage is given', function () {
    $release = Release::factory()->create(['percentage' => 5]);

    artisan("release:push $release->repository")->assertSuccessful();

    expect($release->fresh()->state)->toBe(ReleaseState::COMPLETE);
});

it('pushes a held release to the given percentage keeping it held', function () {
    $release = Release::factory()->held()->create(['percentage' => 5]);

    artisan("release:push $release->repository 50")->assertSuccessful();

    $release->refresh();
    expect($release->percentage)->toBe(50)
        ->and($release->state)->toBe(ReleaseState::HELD);
});

it('rejects a percentage that does not move the release forward', function (string $percentage) {
    $release = Release::factory()->create(['percentage' => 25]);

    artisan("release:push $release->repository $percentage")->assertFailed();

    expect($release->fresh()->percentage)->toBe(25);
})->with([
    'lower' => ['10'],
    'above 100' => ['150'],
    'not a number' => ['half'],
]);

it('fails when there is no rolling or held release', function () {
    $release = Release::factory()->complete()->create();

    artisan("release:push $release->repository")->assertFailed();
});
