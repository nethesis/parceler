<?php

return [
    /*
     * This configures the application endpoints that authenticates the requests through My.
     * Beware that the keys given here are used by the route that authenticates the machines.
     */
    'endpoints' => [
        'enterprise' => env('ENTERPRISE_ENDPOINT', 'https://my.nethesis.it/auth'),
        // Machines migrated to the new My, identified by their NETH- system key
        'enterprise_my' => env('ENTERPRISE_MY_ENDPOINT', 'https://proxy.my.nethesis.it/collect/api/systems/info'),
        'community' => env('COMMUNITY_ENDPOINT', 'https://my.nethserver.com/api/machine/info'),
    ],

    /*
     * Repositories pulled from the upstream disk, keyed by the name used in the download URL.
     * The highest keep_versions semver directories are pulled, skipping the excluded ones.
     * A release moves one step per rollout night, at 02:00 of the given weekdays, the 0 step is for the early access machines.
     */
    'repositories' => [
        'nethsecurity' => [
            'upstream_prefix' => 'stable',
            'exclude_versions' => ['23.05.3', '23.05.4', '23.05.5', '24.10.0'],
            'keep_versions' => 2,
            'rollout' => [
                'steps' => [0, 5, 10, 25, 50, 100],
                'nights' => ['tue', 'wed', 'thu'],
            ],
        ],
    ],
];
