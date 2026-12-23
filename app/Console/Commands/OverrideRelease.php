<?php

//
// Copyright (C) 2026 Nethesis S.r.l.
// SPDX-License-Identifier: AGPL-3.0-or-later
//

namespace App\Console\Commands;

use App\Actions\OverrideReleaseAction;
use App\Exceptions\ReleaseNotFoundException;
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
    public function handle(OverrideReleaseAction $overrideRelease): int
    {
        try {
            $release = $overrideRelease->handle($this->argument('repository'));
        } catch (ReleaseNotFoundException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
        $this->info("Release of '$release->repository' restarted at $release->percentage%.");

        return self::SUCCESS;
    }
}
