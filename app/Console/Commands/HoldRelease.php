<?php

//
// Copyright (C) 2026 Nethesis S.r.l.
// SPDX-License-Identifier: AGPL-3.0-or-later
//

namespace App\Console\Commands;

use App\Models\Release;
use App\ReleaseState;
use Illuminate\Console\Command;

class HoldRelease extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'release:hold {repository}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Stop the rolling release of a repository from moving to its next steps.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $repository = $this->argument('repository');
        $release = Release::query()->rolling($repository)->first();
        if ($release?->state !== ReleaseState::ROLLING) {
            $this->error("Repository '$repository' has no rolling release.");

            return self::FAILURE;
        }
        $release->update(['state' => ReleaseState::HELD]);
        $this->info("Release of '$repository' held at $release->percentage%.");

        return self::SUCCESS;
    }
}
