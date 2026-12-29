<?php

//
// Copyright (C) 2026 Nethesis S.r.l.
// SPDX-License-Identifier: AGPL-3.0-or-later
//

namespace App\Console\Commands;

use App\Actions\PushReleaseAction;
use App\Exceptions\InvalidPercentageException;
use App\Exceptions\ReleaseNotFoundException;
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
    protected $description = 'Move the rolling or held release of a repository forward to the given percentage, or start the waiting one at it, 100 completes it.';

    /**
     * Execute the console command.
     */
    public function handle(PushReleaseAction $pushRelease): int
    {
        $percentage = filter_var($this->argument('percentage'), FILTER_VALIDATE_INT);
        if ($percentage === false) {
            $this->error('Percentage must be a number.');

            return self::FAILURE;
        }
        try {
            $release = $pushRelease->handle($this->argument('repository'), $percentage);
        } catch (ReleaseNotFoundException|InvalidPercentageException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
        $this->info("Release of '$release->repository' pushed to $release->percentage%.");

        return self::SUCCESS;
    }
}
