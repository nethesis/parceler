<?php

use App\Models\Release;
use App\Models\Snapshot;
use App\Models\TicketOverride;
use App\ReleaseState;
use Illuminate\Support\Facades\Cache;

it('completes the first release of a repository at once', function () {
    $snapshot = Snapshot::factory()->create();

    $release = Release::start($snapshot);

    expect($release->state)->toBe(ReleaseState::COMPLETE)
        ->and($release->percentage)->toBe(100);
});

it('stops the rolling release and rolls out the new snapshot from zero', function () {
    $rolling = Release::factory()->create(['percentage' => 25]);
    $snapshot = Snapshot::factory()->create(['repository' => $rolling->repository]);

    $release = Release::start($snapshot);

    expect($rolling->fresh()->state)->toBe(ReleaseState::STOPPED)
        ->and($release->state)->toBe(ReleaseState::ROLLING)
        ->and($release->percentage)->toBe(0)
        ->and($release->previous_release_id)->toBe($rolling->id);
});

it('serves the newest release whose percentage is above the machine ticket', function (int $ticket, string $expected) {
    $complete = Release::factory()->complete()->create();
    $stopped = Release::factory()->stopped()->create([
        'repository' => $complete->repository,
        'snapshot_id' => Snapshot::factory()->create(['repository' => $complete->repository]),
        'previous_release_id' => $complete->id,
        'percentage' => 25,
    ]);
    $rolling = Release::factory()->create([
        'repository' => $complete->repository,
        'snapshot_id' => Snapshot::factory()->create(['repository' => $complete->repository]),
        'previous_release_id' => $stopped->id,
        'percentage' => 5,
    ]);
    $override = TicketOverride::factory()->create(['ticket' => $ticket]);
    $paths = [
        'rolling' => $rolling->snapshot->path,
        'stopped' => $stopped->snapshot->path,
        'complete' => $complete->snapshot->path,
    ];

    expect(Release::pathFor($complete->repository, $override->system_id))->toBe($paths[$expected]);
})->with([
    'below the rolling bar' => [3, 'rolling'],
    'below the bar the stopped release had' => [10, 'stopped'],
    'above both bars' => [30, 'complete'],
]);

it('spreads machines without an override across tickets', function () {
    $complete = Release::factory()->complete()->create();
    $rolling = Release::factory()->create([
        'repository' => $complete->repository,
        'snapshot_id' => Snapshot::factory()->create(['repository' => $complete->repository]),
        'previous_release_id' => $complete->id,
        'percentage' => 50,
    ]);

    $onRolling = collect(range(1, 1000))
        ->filter(fn (int $i): bool => Release::pathFor($complete->repository, "NETH-$i") === $rolling->snapshot->path)
        ->count();

    expect($onRolling)->toBeGreaterThan(400)->toBeLessThan(600);
});

it('rebuilds the chain and the overrides when the cache is lost', function () {
    $complete = Release::factory()->complete()->create();
    $rolling = Release::factory()->create([
        'repository' => $complete->repository,
        'snapshot_id' => Snapshot::factory()->create(['repository' => $complete->repository]),
        'previous_release_id' => $complete->id,
        'percentage' => 5,
    ]);
    $override = TicketOverride::factory()->create(['ticket' => 0]);

    Cache::flush();

    expect(Release::pathFor($complete->repository, $override->system_id))->toBe($rolling->snapshot->path);
});

it('serves the new percentage as soon as the release changes', function () {
    $complete = Release::factory()->complete()->create();
    $rolling = Release::factory()->create([
        'repository' => $complete->repository,
        'snapshot_id' => Snapshot::factory()->create(['repository' => $complete->repository]),
        'previous_release_id' => $complete->id,
    ]);
    $override = TicketOverride::factory()->create(['ticket' => 0]);
    expect(Release::pathFor($complete->repository, $override->system_id))->toBe($complete->snapshot->path);

    $rolling->update(['percentage' => 5]);

    expect(Release::pathFor($complete->repository, $override->system_id))->toBe($rolling->snapshot->path);
});
