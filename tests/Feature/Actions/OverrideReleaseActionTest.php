<?php

use App\Actions\OverrideReleaseAction;
use App\Exceptions\ReleaseNotFoundException;
use App\Models\Release;
use App\ReleaseState;

use function Pest\Laravel\assertModelMissing;

beforeEach(function () {
    config(['repositories.repositories' => [
        'nethsecurity' => [
            'rollout' => ['steps' => [5, 10, 25, 50, 100], 'nights' => ['tue', 'wed', 'thu']],
        ],
    ]]);
});

it('returns the rolling release restarted with the waiting snapshot', function (string $state) {
    $rolling = Release::factory()->create(['repository' => 'nethsecurity', 'percentage' => 25, 'state' => $state]);
    $waiting = Release::factory()->waiting()->create(['repository' => 'nethsecurity']);

    $overridden = (new OverrideReleaseAction)->handle('nethsecurity');

    expect($overridden->is($rolling))->toBeTrue();
    expect($rolling->refresh()->snapshot_id)->toBe($waiting->snapshot_id)
        ->and($rolling->percentage)->toBe(5)
        ->and($rolling->state)->toBe(ReleaseState::ROLLING);
    assertModelMissing($waiting);
})->with(['rolling', 'held']);

it('throws when the rolling or the waiting release is missing', function (string $state) {
    $release = Release::factory()->create(['repository' => 'nethsecurity', 'state' => $state]);

    expect(fn () => (new OverrideReleaseAction)->handle('nethsecurity'))
        ->toThrow(ReleaseNotFoundException::class, "Repository 'nethsecurity' needs both a rolling and a waiting release.");

    expect($release->fresh()->state)->toBe(ReleaseState::from($state));
})->with(['rolling', 'waiting']);
