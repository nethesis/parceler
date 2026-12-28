<?php

use App\Actions\CompareSnapshotAction;
use App\FileChange;
use App\Models\Snapshot;

it('tells what changed from the previous snapshot, by path', function () {
    $previous = Snapshot::factory()->create(['manifest' => [
        'latest_release' => ['size' => 6, 'etag' => 'a'],
        '8.8.1/kept.apk' => ['size' => 10, 'etag' => 'b'],
        '8.8.1/removed.apk' => ['size' => 20, 'etag' => 'c'],
    ]]);
    $snapshot = Snapshot::factory()->create(['manifest' => [
        'latest_release' => ['size' => 6, 'etag' => 'd'],
        '8.8.1/kept.apk' => ['size' => 10, 'etag' => 'b'],
        '8.9.0/added.apk' => ['size' => null, 'etag' => 'e'],
    ]]);

    expect(app(CompareSnapshotAction::class)->handle($snapshot, $previous)->all())->toBe([
        ['path' => '8.8.1/kept.apk', 'size' => 10, 'change' => FileChange::UNCHANGED],
        ['path' => '8.8.1/removed.apk', 'size' => 20, 'change' => FileChange::REMOVED],
        ['path' => '8.9.0/added.apk', 'size' => null, 'change' => FileChange::ADDED],
        ['path' => 'latest_release', 'size' => 6, 'change' => FileChange::CHANGED],
    ]);
});

it('lists every file as added without a previous snapshot', function () {
    $snapshot = Snapshot::factory()->create(['manifest' => ['latest_release' => ['size' => 6, 'etag' => 'a']]]);

    expect(app(CompareSnapshotAction::class)->handle($snapshot, null)->all())->toBe([
        ['path' => 'latest_release', 'size' => 6, 'change' => FileChange::ADDED],
    ]);
});
