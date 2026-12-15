<?php

use App\Models\Release;
use App\Models\Snapshot;

use function Pest\Laravel\artisan;

it('shows the current release of every configured repository', function () {
    config(['repositories.repositories' => [
        'nethsecurity' => ['upstream_prefix' => 'stable', 'exclude_versions' => [], 'keep_versions' => 2],
        'other' => ['upstream_prefix' => 'other', 'exclude_versions' => [], 'keep_versions' => 2],
    ]]);
    $release = Release::factory()->for(Snapshot::factory()->state(['repository' => 'nethsecurity']))->create(['percentage' => 25]);

    artisan('release:status')
        ->expectsTable(
            ['Repository', 'Snapshot', 'State', 'Percentage', 'Previous snapshot'],
            [
                ['nethsecurity', $release->snapshot->path, 'rolling', '25%', '-'],
                ['other', '-', 'no release', '-', '-'],
            ]
        )
        ->assertSuccessful();
});
