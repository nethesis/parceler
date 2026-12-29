<?php

use App\Models\Release;
use App\Models\ReleaseChange;
use App\ReleaseState;

it('records what the release looks like after each change', function () {
    $release = Release::factory()->waiting()->create();

    $release->update(['state' => ReleaseState::ROLLING, 'percentage' => 5]);
    $release->fresh()->update(['state' => ReleaseState::HELD]);

    expect(ReleaseChange::where('release_id', $release->id)->orderBy('id')->get(['snapshot_id', 'state', 'percentage'])->toArray())->toBe([
        ['snapshot_id' => $release->snapshot_id, 'state' => 'waiting', 'percentage' => 0],
        ['snapshot_id' => $release->snapshot_id, 'state' => 'rolling', 'percentage' => 5],
        ['snapshot_id' => $release->snapshot_id, 'state' => 'held', 'percentage' => 5],
    ]);
});

it('records nothing when the release is saved unchanged', function () {
    $release = Release::factory()->create();

    $release->fresh()->save();

    expect(ReleaseChange::count())->toBe(1);
});
