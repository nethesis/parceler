<?php

//
// Copyright (C) 2026 Nethesis S.r.l.
// SPDX-License-Identifier: AGPL-3.0-or-later
//

namespace App\Console\Commands;

use App\Models\Release;
use Illuminate\Console\Command;

class ReleaseStatus extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'release:status';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Show the complete, rolling and waiting release of every repository.';

    /**
     * Execute the console command.
     */
    public function handle(): void
    {
        $this->table(
            ['Repository', 'Complete snapshot', 'Rolling snapshot', 'State', 'Percentage', 'Waiting snapshot'],
            collect(array_keys(config('repositories.repositories')))->map(function (string $repository): array {
                $rolling = Release::query()->rolling($repository)->first();

                return [
                    $repository,
                    Release::query()->complete($repository)->first()?->snapshot->path ?? '-',
                    $rolling?->snapshot->path ?? '-',
                    $rolling?->state->value ?? '-',
                    $rolling ? "$rolling->percentage%" : '-',
                    Release::query()->waiting($repository)->first()?->snapshot->path ?? '-',
                ];
            })
        );
    }
}
