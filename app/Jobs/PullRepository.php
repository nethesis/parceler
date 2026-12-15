<?php

//
// Copyright (C) 2026 Nethesis S.r.l.
// SPDX-License-Identifier: AGPL-3.0-or-later
//

namespace App\Jobs;

use App\Models\Release;
use App\Models\Snapshot;
use App\SnapshotState;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Timeout;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\FileAttributes;
use League\Flysystem\StorageAttributes;

#[Timeout(3600)]
#[Tries(3)]
#[Backoff(60, 300)]
class PullRepository implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    /**
     * Mirror a configured repository from the upstream disk, creating a snapshot only when upstream changed.
     */
    public function __construct(public readonly string $repository) {}

    /**
     * Get the unique ID for the job.
     */
    public function uniqueId(): string
    {
        return $this->repository;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $config = config("repositories.repositories.$this->repository");
        $prefix = $config['upstream_prefix'];
        $upstream = Storage::disk('upstream');
        $local = Storage::disk('snapshots');

        // left behind by a failed attempt
        Snapshot::where('repository', $this->repository)
            ->where('state', SnapshotState::PULLING)
            ->each(function (Snapshot $unfinished) use ($local): void {
                $local->deleteDirectory($unfinished->path);
                $unfinished->delete();
            });

        $versions = collect($upstream->directories($prefix))
            ->map(fn (string $directory): string => basename($directory))
            ->filter(fn (string $version): bool => preg_match('/^\d+\.\d+\.\d+(-[0-9A-Za-z.-]+)?(\+[0-9A-Za-z.-]+)?$/', $version) === 1)
            ->reject(fn (string $version): bool => in_array($version, $config['exclude_versions']))
            ->sort(fn (string $a, string $b): int => version_compare($b, $a))
            ->take($config['keep_versions']);

        // files at the repository root, such as latest_release, plus every file of the kept versions
        $files = collect($upstream->getDriver()->listContents($prefix, false));
        foreach ($versions as $version) {
            $files = $files->concat($upstream->getDriver()->listContents("$prefix/$version", true));
        }

        $manifest = $files
            ->filter(fn (StorageAttributes $item): bool => $item->isFile())
            ->mapWithKeys(fn (FileAttributes $file): array => [
                substr($file->path(), strlen($prefix) + 1) => [
                    'size' => $file->fileSize(),
                    'etag' => $file->extraMetadata()['ETag'] ?? null,
                ],
            ])
            ->sortKeys()
            ->all();

        $previous = Snapshot::where('repository', $this->repository)
            ->where('state', SnapshotState::READY)
            ->latest('id')
            ->first();

        if ($previous?->manifest === $manifest) {
            Log::debug("$this->repository unchanged upstream.");

            return;
        }

        $snapshot = Snapshot::create([
            'repository' => $this->repository,
            'path' => "$this->repository/".now()->format('YmdHis'),
            'state' => SnapshotState::PULLING,
            'manifest' => $manifest,
        ]);

        foreach ($manifest as $file => $attributes) {
            if (($previous?->manifest[$file] ?? null) === $attributes) {
                $local->copy("$previous->path/$file", "$snapshot->path/$file");
            } else {
                $local->writeStream("$snapshot->path/$file", $upstream->readStream("$prefix/$file"));
            }
        }

        $snapshot->update(['state' => SnapshotState::READY]);
        Release::start($snapshot);
        PruneSnapshots::dispatch($this->repository);
        Log::info("Snapshot $snapshot->path ready.");
    }
}
