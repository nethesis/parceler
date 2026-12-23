<?php

//
// Copyright (C) 2026 Nethesis S.r.l.
// SPDX-License-Identifier: AGPL-3.0-or-later
//

namespace App\Console\Commands;

use App\Models\Release;
use App\ReleaseState;
use Illuminate\Console\Command;

class RollbackRelease extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'release:rollback {repository}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Close the rolling release of a repository, every machine goes back to the last complete one.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $repository = $this->argument('repository');
        $release = Release::query()->rolling($repository)->first();
        if (is_null($release)) {
            $this->error("Repository '$repository' has no rolling or held release.");

            return self::FAILURE;
        }
        $release->update(['state' => ReleaseState::ROLLED_BACK]);
        $this->info("Release of '$repository' rolled back.");

        return self::SUCCESS;
    }
}
