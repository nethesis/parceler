<?php

//
// Copyright (C) 2026 Nethesis S.r.l.
// SPDX-License-Identifier: AGPL-3.0-or-later
//

namespace App\Actions;

use App\Exceptions\ReleaseNotFoundException;
use App\Models\Release;
use App\ReleaseState;

class HoldReleaseAction
{
    /**
     * Stops the rolling release of the repository from moving to its next steps.
     *
     * @throws ReleaseNotFoundException
     */
    public function handle(string $repository): Release
    {
        $release = Release::query()->rolling($repository)->first();
        if ($release?->state !== ReleaseState::ROLLING) {
            throw new ReleaseNotFoundException("Repository '$repository' has no rolling release.");
        }
        $release->update(['state' => ReleaseState::HELD]);

        return $release;
    }
}
