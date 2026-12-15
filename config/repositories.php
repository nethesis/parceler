<?php

return [
    /*
     * This configures the application endpoints that authenticates the requests through My.
     * Beware that the keys given here are used by the route that authenticates the machines.
     */
    'endpoints' => [
        'enterprise' => env('ENTERPRISE_ENDPOINT', 'https://my.nethesis.it/auth'),
        'community' => env('COMMUNITY_ENDPOINT', 'https://my.nethserver.com/api/machine/info'),
    ],

    /*
     * Repositories pulled from the upstream disk, keyed by the name used in the download URL.
     * The highest keep_versions semver directories are pulled, skipping the excluded ones.
     * Each new snapshot rolls out one step per rollout night, at 02:00 of the given weekdays.
     */
    'repositories' => [
        'nethsecurity' => [
            'upstream_prefix' => 'stable',
            'exclude_versions' => ['23.05.3', '23.05.4', '23.05.5', '24.10.0'],
            'keep_versions' => 2,
            'rollout' => [
                'steps' => [5, 10, 25, 50, 100],
                'nights' => ['tue', 'wed', 'thu'],
            ],
        ],
    ],

    /*
     * This directory will contain to the repositories that are synced.
     * Subdirectories are expected to be named after the repository.
     */
    'source_folder' => env('REPOSITORY_SOURCE_FOLDER', 'source'),

    /*
     * This directory contains the snapshots of synced repositories.
     */
    'snapshots' => env('REPOSITORY_BASE_FOLDER', 'snapshots'),

    /*
     * Fresh release authentication token
     */
    'release_token' => env('REPOSITORY_RELEASE_TOKEN'),
];
