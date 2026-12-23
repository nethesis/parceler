<?php

//
// Copyright (C) 2026 Nethesis S.r.l.
// SPDX-License-Identifier: AGPL-3.0-or-later
//

namespace App\Actions;

use App\Models\Release;
use App\ReleaseState;

class StepReleaseAction
{
    /**
     * Moves the rolling release of the repository to its next step, or starts the waiting one.
     * Returns null when there is nothing to move, or today isn't one of the repository rollout nights.
     */
    public function handle(string $repository): ?Release
    {
        $rollout = config("repositories.repositories.$repository.rollout");
        if (! in_array(strtolower(now()->format('D')), $rollout['nights'])) {
            return null;
        }
        // the waiting release starts only once nothing is rolling or held
        $release = Release::query()->rolling($repository)->first() ?? Release::query()->waiting($repository)->first();
        if (is_null($release) || $release->state === ReleaseState::HELD) {
            return null;
        }
        // a waiting release is at 0%, so it lands on the first step
        $percentage = collect($rollout['steps'])
            ->first(fn (int $step): bool => $step > $release->percentage, 100);
        $release->update([
            'percentage' => $percentage,
            'state' => $percentage === 100 ? ReleaseState::COMPLETE : ReleaseState::ROLLING,
        ]);

        return $release;
    }
}
