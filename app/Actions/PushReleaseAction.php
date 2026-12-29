<?php

//
// Copyright (C) 2026 Nethesis S.r.l.
// SPDX-License-Identifier: AGPL-3.0-or-later
//

namespace App\Actions;

use App\Exceptions\InvalidPercentageException;
use App\Exceptions\ReleaseNotFoundException;
use App\Models\Release;
use App\ReleaseState;

class PushReleaseAction
{
    /**
     * Moves the rolling or held release of the repository forward to the percentage, or starts the waiting one at it, 100 completes it.
     *
     * @throws ReleaseNotFoundException
     * @throws InvalidPercentageException
     */
    public function handle(string $repository, int $percentage): Release
    {
        $release = Release::query()->rolling($repository)->first() ?? Release::query()->waiting($repository)->first();
        if (is_null($release)) {
            throw new ReleaseNotFoundException("Repository '$repository' has no rolling, held or waiting release.");
        }
        $isWaiting = $release->state === ReleaseState::WAITING;
        $minimum = $isWaiting ? 0 : $release->percentage + 1;
        if ($percentage < $minimum || $percentage > 100) {
            throw new InvalidPercentageException("Percentage must be a number from $minimum to 100.");
        }
        $release->update([
            'percentage' => $percentage,
            'state' => match (true) {
                $percentage === 100 => ReleaseState::COMPLETE,
                $isWaiting => ReleaseState::ROLLING,
                default => $release->state,
            },
        ]);

        return $release;
    }
}
