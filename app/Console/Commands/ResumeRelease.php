<?php

//
// Copyright (C) 2026 Nethesis S.r.l.
// SPDX-License-Identifier: AGPL-3.0-or-later
//

namespace App\Console\Commands;

use App\Actions\ResumeReleaseAction;
use App\Exceptions\ReleaseNotFoundException;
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
    public function handle(ResumeReleaseAction $resumeRelease): int
    {
        try {
            $release = $resumeRelease->handle($this->argument('repository'));
        } catch (ReleaseNotFoundException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
        $this->info("Release of '$release->repository' resumed from $release->percentage%.");

        return self::SUCCESS;
    }
}
