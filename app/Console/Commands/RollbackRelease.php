<?php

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
    protected $description = 'Close the current release of a repository, every machine goes back to the previous one.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $repository = $this->argument('repository');
        $release = Release::current($repository)->first();
        if (is_null($release?->previous_release_id)) {
            $this->error("Repository '$repository' has no release to roll back to.");

            return self::FAILURE;
        }
        $release->update(['state' => ReleaseState::ROLLED_BACK]);
        $this->info("Release of '$repository' rolled back.");

        return self::SUCCESS;
    }
}
