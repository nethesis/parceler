<?php

//
// Copyright (C) 2026 Nethesis S.r.l.
// SPDX-License-Identifier: AGPL-3.0-or-later
//

namespace App\Actions;

use App\Exceptions\ReleaseNotFoundException;
use App\Models\Release;
use App\ReleaseState;

class ResumeReleaseAction
{
    /**
     * Lets the held release of the repository move to its next steps again.
     *
     * @throws ReleaseNotFoundException
     */
    public function handle(string $repository): Release
    {
        $release = Release::query()->rolling($repository)->first();
        if ($release?->state !== ReleaseState::HELD) {
            throw new ReleaseNotFoundException("Repository '$repository' has no held release.");
        }
        $release->update(['state' => ReleaseState::ROLLING]);

        return $release;
    }
}
