<?php

namespace App\Console\Commands;

use App\Jobs\PruneSnapshots;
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
    protected $description = 'Move each rolling release to its next step, if today is one of its repository rollout nights.';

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
            $release = Release::current($repository)->first();
            if ($release?->state !== ReleaseState::ROLLING) {
                continue;
            }
            $percentage = collect($config['rollout']['steps'])
                ->first(fn (int $step): bool => $step > $release->percentage, 100);
            $release->update([
                'percentage' => $percentage,
                'state' => $percentage === 100 ? ReleaseState::COMPLETE : ReleaseState::ROLLING,
            ]);
            PruneSnapshots::dispatch($repository);
            $this->info("Release of '$repository' moved to $percentage%.");
        }

        return self::SUCCESS;
    }
}
