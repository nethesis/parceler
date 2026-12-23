<?php

//
// Copyright (C) 2026 Nethesis S.r.l.
// SPDX-License-Identifier: AGPL-3.0-or-later
//

namespace App\Console\Commands;

use App\Models\Release;
use App\ReleaseState;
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
    public function handle(): int
    {
        $today = strtolower(now()->format('D'));
        foreach (config('repositories.repositories') as $repository => $config) {
            if (! in_array($today, $config['rollout']['nights'])) {
                continue;
            }
            // the waiting release starts only once nothing is rolling or held
            $release = Release::query()->rolling($repository)->first() ?? Release::query()->waiting($repository)->first();
            if (is_null($release) || $release->state === ReleaseState::HELD) {
                continue;
            }
            // a waiting release is at 0%, so it lands on the first step
            $percentage = collect($config['rollout']['steps'])
                ->first(fn (int $step): bool => $step > $release->percentage, 100);
            $release->update([
                'percentage' => $percentage,
                'state' => $percentage === 100 ? ReleaseState::COMPLETE : ReleaseState::ROLLING,
            ]);
            $this->info("Release of '$repository' moved to $percentage%.");
        }

        return self::SUCCESS;
    }
}
