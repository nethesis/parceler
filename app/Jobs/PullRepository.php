<?php

//
// Copyright (C) 2026 Nethesis S.r.l.
// SPDX-License-Identifier: AGPL-3.0-or-later
//

namespace App\Jobs;

use App\Events\SnapshotReady;
use App\Models\Snapshot;
use App\SnapshotState;
use Carbon\CarbonImmutable;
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
use Throwable;

#[Timeout(600)]
#[Tries(3)]
#[Backoff(60, 300)]
class PullRepository implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    /**
     * Set at dispatch, so every attempt works on the same snapshot.
     */
    public readonly CarbonImmutable $startedAt;

    /**
     * Mirror a configured repository from the upstream disk, creating a snapshot only when upstream changed.
     */
    public function __construct(public readonly string $repository)
    {
        $this->startedAt = now()->toImmutable()->startOfSecond();
    }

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

        $this->deleteUnfinishedSnapshot();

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
        // the cast decodes the whole JSON at every read
        $previousManifest = $previous?->manifest;

        if ($previousManifest === $manifest) {
            Log::debug("$this->repository unchanged upstream.");

            return;
        }

        $snapshot = Snapshot::create([
            'repository' => $this->repository,
            'started_at' => $this->startedAt,
            'path' => $this->snapshotPath(),
            'state' => SnapshotState::PULLING,
            'manifest' => $manifest,
        ]);

        foreach ($manifest as $file => $attributes) {
            if (($previousManifest[$file] ?? null) === $attributes) {
                $local->copy("$previous->path/$file", "$snapshot->path/$file");
            } else {
                $local->writeStream("$snapshot->path/$file", $upstream->readStream("$prefix/$file"));
            }
        }

        $snapshot->update(['state' => SnapshotState::READY]);
        Log::info("Snapshot $snapshot->path ready.");
        SnapshotReady::dispatch($snapshot);
    }

    /**
     * Handle a job failure.
     */
    public function failed(?Throwable $exception): void
    {
        $this->deleteUnfinishedSnapshot();
    }

    private function snapshotPath(): string
    {
        return "$this->repository/{$this->startedAt->format('YmdHis')}";
    }

    /**
     * Deletes the snapshot a previous attempt of this job left half pulled.
     */
    private function deleteUnfinishedSnapshot(): void
    {
        $unfinished = Snapshot::where('path', $this->snapshotPath())
            ->where('state', SnapshotState::PULLING)
            ->first();
        if (is_null($unfinished)) {
            return;
        }
        Storage::disk('snapshots')->deleteDirectory($unfinished->path);
        $unfinished->delete();
    }
}
