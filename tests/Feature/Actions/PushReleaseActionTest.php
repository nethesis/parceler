<?php

use App\Actions\PushReleaseAction;
use App\Exceptions\InvalidPercentageException;
use App\Exceptions\ReleaseNotFoundException;
use App\Models\Release;
use App\ReleaseState;

it('returns the release at its new percentage', function (int $percentage, ReleaseState $state) {
    $release = Release::factory()->create(['percentage' => 25]);

    $pushed = (new PushReleaseAction)->handle($release->repository, $percentage);

    expect($pushed->is($release))->toBeTrue();
    expect($release->refresh()->percentage)->toBe($percentage)
        ->and($release->state)->toBe($state);
})->with([
    'still rolling' => [26, ReleaseState::ROLLING],
    'complete' => [100, ReleaseState::COMPLETE],
]);

it('keeps a held release held', function () {
    $release = Release::factory()->held()->create(['percentage' => 5]);

    (new PushReleaseAction)->handle($release->repository, 50);

    expect($release->refresh()->percentage)->toBe(50)
        ->and($release->state)->toBe(ReleaseState::HELD);
});

it('rejects a percentage that does not move the release forward', function (int $percentage) {
    $release = Release::factory()->create(['percentage' => 25]);

    expect(fn () => (new PushReleaseAction)->handle($release->repository, $percentage))
        ->toThrow(InvalidPercentageException::class, 'Percentage must be a number above 25 and up to 100.');

    expect($release->fresh()->percentage)->toBe(25);
})->with([
    'lower' => 10,
    'the current one' => 25,
    'above 100' => 101,
]);

it('throws when there is no rolling or held release', function () {
    $release = Release::factory()->complete()->create(['repository' => 'nethsecurity']);

    expect(fn () => (new PushReleaseAction)->handle('nethsecurity', 100))
        ->toThrow(ReleaseNotFoundException::class, "Repository 'nethsecurity' has no rolling or held release.");

    expect($release->fresh()->state)->toBe(ReleaseState::COMPLETE);
});
