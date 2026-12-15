<?php

//
// Copyright (C) 2026 Nethesis S.r.l.
// SPDX-License-Identifier: AGPL-3.0-or-later
//

namespace App\Jobs;

use App\Models\Release;
use App\Models\Snapshot;
use App\ReleaseState;
use App\SnapshotState;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Timeout;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

#[Timeout(3600)]
class PruneSnapshots implements ShouldQueue
{
    use Queueable;

    /**
     * Delete the files of the snapshots no download can get anymore, keeping one complete release more for rollbacks.
     */
    public function __construct(public readonly string $repository) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $keep = [];
        $release = Release::current($this->repository)->first();
        while (! is_null($release)) {
            $keep[] = $release->snapshot_id;
            if ($release->state === ReleaseState::COMPLETE) {
                $keep[] = $release->previousRelease?->snapshot_id;
                break;
            }
            $release = $release->previousRelease;
        }

        Snapshot::where('repository', $this->repository)
            ->where('state', SnapshotState::READY)
            ->whereNotIn('id', array_filter($keep))
            ->each(function (Snapshot $snapshot): void {
                Storage::disk('snapshots')->deleteDirectory($snapshot->path);
                $snapshot->update(['state' => SnapshotState::DELETED]);
                Log::info("Snapshot $snapshot->path deleted.");
            });
    }
}
