<?php

//
// Copyright (C) 2026 Nethesis S.r.l.
// SPDX-License-Identifier: AGPL-3.0-or-later
//

namespace App\Listeners;

use App\Events\SnapshotReady;
use App\Models\Release;
use App\ReleaseState;

class ReleaseSnapshot
{
    /**
     * Completes the first snapshot of a repository at once, the next ones wait for the rolling release.
     * A newer snapshot takes the place of the one already waiting.
     */
    public function handle(SnapshotReady $event): void
    {
        $repository = $event->snapshot->repository;

        // handles the case of the first snapshot of a repository, which is released at once
        if (Release::query()->complete($repository)->doesntExist()) {
            Release::create([
                'repository' => $repository,
                'snapshot_id' => $event->snapshot->id,
                'percentage' => 100,
                'state' => ReleaseState::COMPLETE,
            ]);

            return;
        }

        // replaces current waiting snapshot with the new one
        $waiting = Release::query()->waiting($repository)->first();
        if (! is_null($waiting)) {
            $waiting->update(['snapshot_id' => $event->snapshot->id]);

            return;
        }

        // creates a new waiting snapshot for the repository
        Release::create([
            'repository' => $repository,
            'snapshot_id' => $event->snapshot->id,
            'percentage' => 0,
            'state' => ReleaseState::WAITING,
        ]);
    }
}
