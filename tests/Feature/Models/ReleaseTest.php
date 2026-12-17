<?php

use App\Models\Release;
use App\Models\Snapshot;
use App\Models\TicketOverride;
use Illuminate\Support\Facades\Cache;

it('serves the rolling release below the machine ticket and the last complete one above', function (int $ticket, string $expected) {
    $complete = Release::factory()->complete()->create();
    $rolling = Release::factory()->create([
        'snapshot_id' => Snapshot::factory()->create(['repository' => $complete->repository]),
        'percentage' => 25,
    ]);
    $override = TicketOverride::factory()->create(['ticket' => $ticket]);
    $paths = ['rolling' => $rolling->snapshot->path, 'complete' => $complete->snapshot->path];

    expect(Release::pathFor($complete->repository, $override->system_id))->toBe($paths[$expected]);
})->with([
    'below the bar' => [10, 'rolling'],
    'above the bar' => [30, 'complete'],
]);

it('serves the last complete release while the next one is waiting', function () {
    $complete = Release::factory()->complete()->create();
    Release::factory()->waiting()->create([
        'snapshot_id' => Snapshot::factory()->create(['repository' => $complete->repository]),
    ]);
    $override = TicketOverride::factory()->create(['ticket' => 0]);

    expect(Release::pathFor($complete->repository, $override->system_id))->toBe($complete->snapshot->path);
});

it('spreads machines without an override across tickets', function () {
    $complete = Release::factory()->complete()->create();
    $rolling = Release::factory()->create([
        'snapshot_id' => Snapshot::factory()->create(['repository' => $complete->repository]),
        'percentage' => 50,
    ]);

    $onRolling = collect(range(1, 1000))
        ->filter(fn (int $i): bool => Release::pathFor($complete->repository, "NETH-$i") === $rolling->snapshot->path)
        ->count();

    expect($onRolling)->toBeGreaterThan(400)->toBeLessThan(600);
});

it('rebuilds the release and the override when the cache is lost', function () {
    $complete = Release::factory()->complete()->create();
    $rolling = Release::factory()->create([
        'snapshot_id' => Snapshot::factory()->create(['repository' => $complete->repository]),
        'percentage' => 5,
    ]);
    $override = TicketOverride::factory()->create(['ticket' => 0]);

    Cache::flush();

    expect(Release::pathFor($complete->repository, $override->system_id))->toBe($rolling->snapshot->path);
});

it('serves the new percentage as soon as the release changes', function () {
    $complete = Release::factory()->complete()->create();
    $rolling = Release::factory()->create([
        'snapshot_id' => Snapshot::factory()->create(['repository' => $complete->repository]),
    ]);
    $override = TicketOverride::factory()->create(['ticket' => 0]);
    expect(Release::pathFor($complete->repository, $override->system_id))->toBe($complete->snapshot->path);

    $rolling->update(['percentage' => 5]);

    expect(Release::pathFor($complete->repository, $override->system_id))->toBe($rolling->snapshot->path);
});

it('serves the new override as soon as it changes', function () {
    $complete = Release::factory()->complete()->create();
    $rolling = Release::factory()->create([
        'snapshot_id' => Snapshot::factory()->create(['repository' => $complete->repository]),
        'percentage' => 50,
    ]);
    $override = TicketOverride::factory()->create(['ticket' => 99]);
    expect(Release::pathFor($complete->repository, $override->system_id))->toBe($complete->snapshot->path);

    $override->update(['ticket' => 0]);

    expect(Release::pathFor($complete->repository, $override->system_id))->toBe($rolling->snapshot->path);
});
