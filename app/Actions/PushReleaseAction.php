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
     * Moves the rolling or held release of the repository forward to the percentage, 100 completes it.
     *
     * @throws ReleaseNotFoundException
     * @throws InvalidPercentageException
     */
    public function handle(string $repository, int $percentage): Release
    {
        $release = Release::query()->rolling($repository)->first();
        if (is_null($release)) {
            throw new ReleaseNotFoundException("Repository '$repository' has no rolling or held release.");
        }
        if ($percentage <= $release->percentage || $percentage > 100) {
            throw new InvalidPercentageException("Percentage must be a number above $release->percentage and up to 100.");
        }
        $release->update([
            'percentage' => $percentage,
            'state' => $percentage === 100 ? ReleaseState::COMPLETE : $release->state,
        ]);

        return $release;
    }
}
