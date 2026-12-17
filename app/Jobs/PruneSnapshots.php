<?php

//
// Copyright (C) 2026 Nethesis S.r.l.
// SPDX-License-Identifier: AGPL-3.0-or-later
//

namespace App\Jobs;

use App\Models\Snapshot;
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
     * Marks the snapshots no download can get, deleting their files on the next run.
     */
    public function handle(): void
    {
        foreach (array_keys(config('repositories.repositories')) as $repository) {
            // a run later no download can still be resolving them
            Snapshot::query()->unreachable($repository)
                ->where('state', SnapshotState::UNREACHABLE)
                ->each(function (Snapshot $snapshot): void {
                    Storage::disk('snapshots')->deleteDirectory($snapshot->path);
                    $snapshot->update(['state' => SnapshotState::DELETED]);
                    Log::info("Snapshot $snapshot->path deleted.");
                });

            Snapshot::query()->unreachable($repository)
                ->where('state', SnapshotState::READY)
                ->update(['state' => SnapshotState::UNREACHABLE]);
        }
    }
}
