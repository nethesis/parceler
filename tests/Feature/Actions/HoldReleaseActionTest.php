<?php

use App\Actions\HoldReleaseAction;
use App\Exceptions\ReleaseNotFoundException;
use App\Models\Release;
use App\ReleaseState;

it('returns the release held at its percentage', function () {
    $release = Release::factory()->create(['percentage' => 25]);

    $held = (new HoldReleaseAction)->handle($release->repository);

    expect($held->is($release))->toBeTrue();
    expect($release->refresh()->state)->toBe(ReleaseState::HELD)
        ->and($release->percentage)->toBe(25);
});

it('throws when the release is not rolling', function (string $state) {
    $release = Release::factory()->create(['repository' => 'nethsecurity', 'state' => $state]);

    expect(fn () => (new HoldReleaseAction)->handle('nethsecurity'))
        ->toThrow(ReleaseNotFoundException::class, "Repository 'nethsecurity' has no rolling release.");

    expect($release->fresh()->state)->toBe(ReleaseState::from($state));
})->with(['held', 'complete']);
