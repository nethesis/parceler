<?php

use App\Actions\ResumeReleaseAction;
use App\Exceptions\ReleaseNotFoundException;
use App\Models\Release;
use App\ReleaseState;

it('returns the release rolling from its percentage', function () {
    $release = Release::factory()->held()->create(['percentage' => 25]);

    $resumed = (new ResumeReleaseAction)->handle($release->repository);

    expect($resumed->is($release))->toBeTrue();
    expect($release->refresh()->state)->toBe(ReleaseState::ROLLING)
        ->and($release->percentage)->toBe(25);
});

it('throws when the release is not held', function (string $state) {
    $release = Release::factory()->create(['repository' => 'nethsecurity', 'state' => $state]);

    expect(fn () => (new ResumeReleaseAction)->handle('nethsecurity'))
        ->toThrow(ReleaseNotFoundException::class, "Repository 'nethsecurity' has no held release.");

    expect($release->fresh()->state)->toBe(ReleaseState::from($state));
})->with(['rolling', 'waiting']);
