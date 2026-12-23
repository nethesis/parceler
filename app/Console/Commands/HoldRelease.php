<?php

//
// Copyright (C) 2026 Nethesis S.r.l.
// SPDX-License-Identifier: AGPL-3.0-or-later
//

namespace App\Console\Commands;

use App\Actions\HoldReleaseAction;
use App\Exceptions\ReleaseNotFoundException;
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
    public function handle(HoldReleaseAction $holdRelease): int
    {
        try {
            $release = $holdRelease->handle($this->argument('repository'));
        } catch (ReleaseNotFoundException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
        $this->info("Release of '$release->repository' held at $release->percentage%.");

        return self::SUCCESS;
    }
}
