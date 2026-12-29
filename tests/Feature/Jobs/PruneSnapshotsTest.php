<?php

use App\Jobs\PruneSnapshots;
use App\Models\Release;
use App\Models\Snapshot;
use App\SnapshotState;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    config(['repositories.repositories' => [
        'nethsecurity' => ['upstream_prefix' => 'stable', 'exclude_versions' => [], 'keep_versions' => 2],
    ]]);
    $this->local = Storage::fake('snapshots');
    $snapshot = fn (): Snapshot => Snapshot::factory()->create(['repository' => 'nethsecurity']);
    $this->oldComplete = Release::factory()->complete()->create(['snapshot_id' => $snapshot()])->snapshot;
    $complete = Release::factory()->complete()->create(['snapshot_id' => $snapshot()]);
    $rolledBack = Release::factory()->create(['snapshot_id' => $snapshot(), 'state' => 'rolled_back']);
    $rolling = Release::factory()->create(['snapshot_id' => $snapshot(), 'percentage' => 5]);
    // swapped out of the waiting release by the newer snapshot
    $this->replaced = $snapshot();
    $waiting = Release::factory()->waiting()->create(['snapshot_id' => $snapshot()]);
    $this->kept = collect([$complete, $rolledBack, $rolling, $waiting])
        ->map(fn (Release $release): Snapshot => $release->snapshot);
    foreach (Snapshot::all() as $each) {
        $this->local->put("$each->path/latest_release", '8.9.0');
    }
});

it('marks the snapshots no download can get, keeping their files', function () {
    PruneSnapshots::dispatchSync();

    foreach ($this->kept as $kept) {
        expect($kept->fresh()->state)->toBe(SnapshotState::READY);
    }
    foreach ([$this->oldComplete, $this->replaced] as $unreachable) {
        expect($unreachable->fresh()->state)->toBe(SnapshotState::UNREACHABLE)
            ->and($this->local->exists($unreachable->path))->toBeTrue();
    }
});

it('deletes the files of the unreachable snapshots on the next run', function () {
    PruneSnapshots::dispatchSync();
    PruneSnapshots::dispatchSync();

    foreach ($this->kept as $kept) {
        expect($kept->fresh()->state)->toBe(SnapshotState::READY)
            ->and($this->local->exists($kept->path))->toBeTrue();
    }
    foreach ([$this->oldComplete, $this->replaced] as $deleted) {
        expect($deleted->fresh()->state)->toBe(SnapshotState::DELETED)
            ->and($this->local->exists($deleted->path))->toBeFalse();
    }
});

it('keeps the newest snapshot before its release is created', function () {
    $newest = Snapshot::factory()->create(['repository' => 'nethsecurity']);

    PruneSnapshots::dispatchSync();
    PruneSnapshots::dispatchSync();

    expect($newest->fresh()->state)->toBe(SnapshotState::READY);
});

it('does not touch a snapshot still being pulled', function () {
    $pulling = Snapshot::factory()->pulling()->create(['repository' => 'nethsecurity']);

    PruneSnapshots::dispatchSync();
    PruneSnapshots::dispatchSync();

    expect($pulling->fresh()->state)->toBe(SnapshotState::PULLING);
});
