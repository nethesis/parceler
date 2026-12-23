<?php

//
// Copyright (C) 2026 Nethesis S.r.l.
// SPDX-License-Identifier: AGPL-3.0-or-later
//

namespace App\Console\Commands;

use App\Models\Release;
use App\ReleaseState;
use Illuminate\Console\Command;

class ResumeRelease extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'release:resume {repository}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Let a held release of a repository move to its next steps again.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $repository = $this->argument('repository');
        $release = Release::query()->rolling($repository)->first();
        if ($release?->state !== ReleaseState::HELD) {
            $this->error("Repository '$repository' has no held release.");

            return self::FAILURE;
        }
        $release->update(['state' => ReleaseState::ROLLING]);
        $this->info("Release of '$repository' resumed from $release->percentage%.");

        return self::SUCCESS;
    }
}
