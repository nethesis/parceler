<?php

//
// Copyright (C) 2026 Nethesis S.r.l.
// SPDX-License-Identifier: AGPL-3.0-or-later
//

namespace App\Console\Commands;

use App\Jobs\PullRepository;
use Illuminate\Console\Command;

class PullRepositories extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'repository:pull {repository?}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Dispatch a pull of the given configured repository, or of every one when none is given.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $repository = $this->argument('repository');
        if (is_null($repository)) {
            foreach (array_keys(config('repositories.repositories')) as $name) {
                PullRepository::dispatch($name);
            }
            $this->info('Dispatched a pull of every repository.');

            return self::SUCCESS;
        }
        if (is_null(config("repositories.repositories.$repository"))) {
            $this->error("Repository '$repository' is not configured.");

            return self::FAILURE;
        }
        PullRepository::dispatch($repository);
        $this->info("Dispatched a pull of '$repository'.");

        return self::SUCCESS;
    }
}
