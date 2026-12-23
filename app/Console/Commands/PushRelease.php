<?php

//
// Copyright (C) 2026 Nethesis S.r.l.
// SPDX-License-Identifier: AGPL-3.0-or-later
//

namespace App\Console\Commands;

use App\Models\Release;
use App\ReleaseState;
use Illuminate\Console\Command;

class PushRelease extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'release:push {repository} {percentage=100}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Move the rolling or held release of a repository forward to the given percentage, 100 completes it.';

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
        $percentage = filter_var($this->argument('percentage'), FILTER_VALIDATE_INT);
        if ($percentage === false || $percentage <= $release->percentage || $percentage > 100) {
            $this->error("Percentage must be a number above $release->percentage and up to 100.");

            return self::FAILURE;
        }
        $release->update([
            'percentage' => $percentage,
            'state' => $percentage === 100 ? ReleaseState::COMPLETE : $release->state,
        ]);
        $this->info("Release of '$repository' pushed to $percentage%.");

        return self::SUCCESS;
    }
}
