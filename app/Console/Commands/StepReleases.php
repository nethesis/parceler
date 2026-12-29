<?php

//
// Copyright (C) 2026 Nethesis S.r.l.
// SPDX-License-Identifier: AGPL-3.0-or-later
//

namespace App\Console\Commands;

use App\Actions\StepReleaseAction;
use Illuminate\Console\Command;

class StepReleases extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'release:step';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Move each rolling release to its next step, or start the waiting one, if today is one of its repository rollout nights.';

    /**
     * Execute the console command.
     */
    public function handle(StepReleaseAction $stepRelease): int
    {
        foreach (array_keys(config('repositories.repositories')) as $repository) {
            $release = $stepRelease->handle($repository);
            if (! is_null($release)) {
                $this->info("Release of '$repository' moved to $release->percentage%.");
            }
        }

        return self::SUCCESS;
    }
}
