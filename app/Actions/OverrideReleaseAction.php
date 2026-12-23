<?php

//
// Copyright (C) 2026 Nethesis S.r.l.
// SPDX-License-Identifier: AGPL-3.0-or-later
//

namespace App\Actions;

use App\Exceptions\ReleaseNotFoundException;
use App\Models\Release;
use App\ReleaseState;

class OverrideReleaseAction
{
    /**
     * Puts the waiting snapshot of the repository on its rolling release and restarts the rollout from the first step.
     *
     * @throws ReleaseNotFoundException
     */
    public function handle(string $repository): Release
    {
        $rolling = Release::query()->rolling($repository)->first();
        $waiting = Release::query()->waiting($repository)->first();
        if (is_null($rolling) || is_null($waiting)) {
            throw new ReleaseNotFoundException("Repository '$repository' needs both a rolling and a waiting release.");
        }
        // keeping the rolling release id keeps the machine tickets, so the same machines get the fix first
        $rolling->update([
            'snapshot_id' => $waiting->snapshot_id,
            'percentage' => config("repositories.repositories.$repository.rollout.steps")[0],
            'state' => ReleaseState::ROLLING,
        ]);
        $waiting->delete();

        return $rolling;
    }
}
