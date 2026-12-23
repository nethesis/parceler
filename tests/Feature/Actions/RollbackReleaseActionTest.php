<?php

use App\Actions\RollbackReleaseAction;
use App\Exceptions\ReleaseNotFoundException;
use App\Models\Release;
use App\ReleaseState;

it('returns the release rolled back', function (string $state) {
    $release = Release::factory()->create(['state' => $state]);

    $rolledBack = (new RollbackReleaseAction)->handle($release->repository);

    expect($rolledBack->is($release))->toBeTrue();
    expect($release->fresh()->state)->toBe(ReleaseState::ROLLED_BACK);
})->with(['rolling', 'held']);

it('sends the machines back to the last complete release', function () {
    $complete = Release::factory()->complete()->create(['repository' => 'nethsecurity']);
    Release::factory()->create(['repository' => 'nethsecurity', 'percentage' => 25]);

    (new RollbackReleaseAction)->handle('nethsecurity');

    expect(Release::pathFor('nethsecurity', 'NETH-1'))->toBe($complete->snapshot->path);
});

it('throws when there is no rolling or held release', function () {
    $release = Release::factory()->waiting()->create(['repository' => 'nethsecurity']);

    expect(fn () => (new RollbackReleaseAction)->handle('nethsecurity'))
        ->toThrow(ReleaseNotFoundException::class, "Repository 'nethsecurity' has no rolling or held release.");

    expect($release->fresh()->state)->toBe(ReleaseState::WAITING);
});
