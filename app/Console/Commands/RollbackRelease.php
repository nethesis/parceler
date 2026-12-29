<?php

//
// Copyright (C) 2026 Nethesis S.r.l.
// SPDX-License-Identifier: AGPL-3.0-or-later
//

namespace App\Console\Commands;

use App\Actions\RollbackReleaseAction;
use App\Exceptions\ReleaseNotFoundException;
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
    public function handle(RollbackReleaseAction $rollbackRelease): int
    {
        try {
            $release = $rollbackRelease->handle($this->argument('repository'));
        } catch (ReleaseNotFoundException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
        $this->info("Release of '$release->repository' rolled back.");

        return self::SUCCESS;
    }
}
