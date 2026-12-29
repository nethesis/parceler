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
        ->toThrow(InvalidPercentageException::class, 'Percentage must be a number from 26 to 100.');

    expect($release->fresh()->percentage)->toBe(25);
})->with([
    'lower' => 10,
    'the current one' => 25,
    'above 100' => 101,
]);

it('starts the waiting release at the percentage', function (int $percentage, ReleaseState $state) {
    $release = Release::factory()->waiting()->create();

    (new PushReleaseAction)->handle($release->repository, $percentage);

    expect($release->refresh()->percentage)->toBe($percentage)
        ->and($release->state)->toBe($state);
})->with([
    'early access' => [0, ReleaseState::ROLLING],
    'a later step' => [25, ReleaseState::ROLLING],
    'complete' => [100, ReleaseState::COMPLETE],
]);

it('rejects a percentage below 0 for the waiting release', function () {
    $release = Release::factory()->waiting()->create();

    expect(fn () => (new PushReleaseAction)->handle($release->repository, -1))
        ->toThrow(InvalidPercentageException::class, 'Percentage must be a number from 0 to 100.');

    expect($release->fresh()->state)->toBe(ReleaseState::WAITING);
});

it('pushes the rolling release and leaves the waiting one alone', function () {
    $rolling = Release::factory()->create(['repository' => 'nethsecurity', 'percentage' => 0]);
    $waiting = Release::factory()->waiting()->create(['repository' => 'nethsecurity']);

    (new PushReleaseAction)->handle('nethsecurity', 5);

    expect($rolling->fresh()->percentage)->toBe(5)
        ->and($waiting->fresh()->state)->toBe(ReleaseState::WAITING);
});

it('throws when there is no rolling, held or waiting release', function () {
    $release = Release::factory()->complete()->create(['repository' => 'nethsecurity']);

    expect(fn () => (new PushReleaseAction)->handle('nethsecurity', 100))
        ->toThrow(ReleaseNotFoundException::class, "Repository 'nethsecurity' has no rolling, held or waiting release.");

    expect($release->fresh()->state)->toBe(ReleaseState::COMPLETE);
});
