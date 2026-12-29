<?php

use App\Models\Release;
use App\Models\Snapshot;

use function Pest\Laravel\artisan;

it('shows the complete, rolling and waiting release of every configured repository', function () {
    config(['repositories.repositories' => [
        'nethsecurity' => ['upstream_prefix' => 'stable', 'exclude_versions' => [], 'keep_versions' => 2],
        'other' => ['upstream_prefix' => 'other', 'exclude_versions' => [], 'keep_versions' => 2],
    ]]);
    $complete = Release::factory()->complete()->for(Snapshot::factory()->state(['repository' => 'nethsecurity']))->create();
    $rolling = Release::factory()->for(Snapshot::factory()->state(['repository' => 'nethsecurity']))->create(['percentage' => 25]);
    $waiting = Release::factory()->waiting()->for(Snapshot::factory()->state(['repository' => 'nethsecurity']))->create();

    artisan('release:status')
        ->expectsTable(
            ['Repository', 'Complete snapshot', 'Rolling snapshot', 'State', 'Percentage', 'Waiting snapshot'],
            [
                ['nethsecurity', $complete->snapshot->path, $rolling->snapshot->path, 'rolling', '25%', $waiting->snapshot->path],
                ['other', '-', '-', '-', '-', '-'],
            ]
        )
        ->assertSuccessful();
});
