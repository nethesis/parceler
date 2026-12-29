<?php

use App\Actions\LookUpSystemAction;
use App\Models\Release;
use App\Models\Snapshot;
use App\Models\TicketOverride;

it('returns the release a machine with a fixed ticket gets', function (int $ticket, string $expected) {
    $complete = Release::factory()->complete()->create();
    $rolling = Release::factory()->held()->create([
        'snapshot_id' => Snapshot::factory()->create(['repository' => $complete->repository]),
        'percentage' => 25,
    ]);
    $override = TicketOverride::factory()->create(['system_id' => 'NETH-1', 'ticket' => $ticket]);
    $snapshot = ['rolling' => $rolling, 'complete' => $complete][$expected]->snapshot;

    $result = (new LookUpSystemAction)->handle('NETH-1');

    expect($result['ticket'])->toBe($ticket)
        ->and($result['ticket_override']->is($override))->toBeTrue()
        ->and($result['release'])->toBe($expected)
        ->and($result['snapshot'])->toBe([
            'id' => $snapshot->id,
            'pulled_at' => $snapshot->started_at->toISOString(),
        ]);
})->with([
    'reached' => [25, 'rolling'],
    'not reached' => [26, 'complete'],
]);

it('agrees with what the machines without a fixed ticket download', function () {
    $complete = Release::factory()->complete()->create();
    Release::factory()->create([
        'snapshot_id' => Snapshot::factory()->create(['repository' => $complete->repository]),
        'percentage' => 50,
    ]);
    $releases = [];

    foreach (range(1, 50) as $i) {
        $result = (new LookUpSystemAction)->handle("NETH-$i");

        expect($result['ticket'])->toBeBetween(1, 100)
            ->and($result['ticket_override'])->toBeNull()
            ->and(Snapshot::find($result['snapshot']['id'])->path)->toBe(Release::pathFor($complete->repository, "NETH-$i"));
        $releases[] = $result['release'];
    }

    expect($releases)->toContain('rolling', 'complete');
});

it('returns the complete release and no ticket when nothing is rolling out', function () {
    $complete = Release::factory()->complete()->create();
    Release::factory()->waiting()->create([
        'snapshot_id' => Snapshot::factory()->create(['repository' => $complete->repository]),
    ]);

    $result = (new LookUpSystemAction)->handle('NETH-1');

    expect($result['ticket'])->toBeNull()
        ->and($result['release'])->toBe('complete')
        ->and($result['snapshot']['id'])->toBe($complete->snapshot_id);
});
