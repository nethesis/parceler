<?php

//
// Copyright (C) 2026 Nethesis S.r.l.
// SPDX-License-Identifier: AGPL-3.0-or-later
//

namespace App\Console\Commands;

use App\Models\Release;
use App\ReleaseState;
use Illuminate\Console\Command;

class OverrideRelease extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'release:override {repository}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Put the waiting snapshot of a repository on its rolling release and restart the rollout from the first step.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $repository = $this->argument('repository');
        $rolling = Release::query()->rolling($repository)->first();
        $waiting = Release::query()->waiting($repository)->first();
        if (is_null($rolling) || is_null($waiting)) {
            $this->error("Repository '$repository' needs both a rolling and a waiting release.");

            return self::FAILURE;
        }
        // keeping the rolling release id keeps the machine tickets, so the same machines get the fix first
        $percentage = config("repositories.repositories.$repository.rollout.steps")[0];
        $rolling->update([
            'snapshot_id' => $waiting->snapshot_id,
            'percentage' => $percentage,
            'state' => ReleaseState::ROLLING,
        ]);
        $waiting->delete();
        $this->info("Release of '$repository' restarted at $percentage%.");

        return self::SUCCESS;
    }
}
