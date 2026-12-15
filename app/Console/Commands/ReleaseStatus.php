<?php

namespace App\Console\Commands;

use App\Models\Release;
use Illuminate\Console\Command;

class ReleaseStatus extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'release:status';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Show the current release of every repository.';

    /**
     * Execute the console command.
     */
    public function handle(): void
    {
        $this->table(
            ['Repository', 'Snapshot', 'State', 'Percentage', 'Previous snapshot'],
            collect(array_keys(config('repositories.repositories')))->map(function (string $repository): array {
                $release = Release::current($repository)->first();

                return [
                    $repository,
                    $release?->snapshot->path ?? '-',
                    $release?->state->value ?? 'no release',
                    $release ? "$release->percentage%" : '-',
                    $release?->previousRelease?->snapshot->path ?? '-',
                ];
            })
        );
    }
}
