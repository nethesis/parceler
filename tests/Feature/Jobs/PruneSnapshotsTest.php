<?php

use App\Jobs\PruneSnapshots;
use App\Models\Release;
use App\Models\Snapshot;
use App\ReleaseState;
use App\SnapshotState;
use Illuminate\Support\Facades\Storage;

it('keeps the chain and one complete release before it, deleting older snapshots', function () {
    $local = Storage::fake('snapshots');
    $oldest = Release::factory()->complete()->create(['repository' => 'nethsecurity', 'snapshot_id' => Snapshot::factory()->create(['repository' => 'nethsecurity'])]);
    $margin = Release::factory()->complete()->create(['repository' => 'nethsecurity', 'snapshot_id' => Snapshot::factory()->create(['repository' => 'nethsecurity']), 'previous_release_id' => $oldest->id]);
    $complete = Release::factory()->complete()->create(['repository' => 'nethsecurity', 'snapshot_id' => Snapshot::factory()->create(['repository' => 'nethsecurity']), 'previous_release_id' => $margin->id]);
    $rolling = Release::factory()->create(['repository' => 'nethsecurity', 'snapshot_id' => Snapshot::factory()->create(['repository' => 'nethsecurity']), 'previous_release_id' => $complete->id]);
    foreach ([$oldest, $margin, $complete, $rolling] as $release) {
        $local->put("{$release->snapshot->path}/latest_release", '8.9.0');
    }

    PruneSnapshots::dispatchSync('nethsecurity');

    expect($oldest->snapshot->fresh()->state)->toBe(SnapshotState::DELETED)
        ->and($local->exists($oldest->snapshot->path))->toBeFalse()
        ->and($oldest->fresh())->not->toBeNull();
    foreach ([$margin, $complete, $rolling] as $release) {
        expect($local->exists("{$release->snapshot->path}/latest_release"))->toBeTrue();
    }
});

it('deletes the snapshot of a rolled back release', function () {
    $local = Storage::fake('snapshots');
    $complete = Release::factory()->complete()->create(['repository' => 'nethsecurity', 'snapshot_id' => Snapshot::factory()->create(['repository' => 'nethsecurity'])]);
    $rolledBack = Release::factory()->create(['repository' => 'nethsecurity', 'snapshot_id' => Snapshot::factory()->create(['repository' => 'nethsecurity']), 'previous_release_id' => $complete->id, 'state' => ReleaseState::ROLLED_BACK]);
    $local->put("{$rolledBack->snapshot->path}/latest_release", '8.9.0');

    PruneSnapshots::dispatchSync('nethsecurity');

    expect($rolledBack->snapshot->fresh()->state)->toBe(SnapshotState::DELETED)
        ->and($local->exists($rolledBack->snapshot->path))->toBeFalse();
});

it('does not touch a snapshot still being pulled', function () {
    $local = Storage::fake('snapshots');
    Release::factory()->complete()->create(['repository' => 'nethsecurity', 'snapshot_id' => Snapshot::factory()->create(['repository' => 'nethsecurity'])]);
    $pulling = Snapshot::factory()->pulling()->create(['repository' => 'nethsecurity']);
    $local->put("$pulling->path/latest_release", '8.9.0');

    PruneSnapshots::dispatchSync('nethsecurity');

    expect($pulling->fresh()->state)->toBe(SnapshotState::PULLING)
        ->and($local->exists("$pulling->path/latest_release"))->toBeTrue();
});
