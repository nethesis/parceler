<?php

//
// Copyright (C) 2026 Nethesis S.r.l.
// SPDX-License-Identifier: AGPL-3.0-or-later
//

namespace App\Actions;

use App\Exceptions\ReleaseNotFoundException;
use App\Models\Release;
use App\ReleaseState;

class RollbackReleaseAction
{
    /**
     * Closes the rolling or held release of the repository, every machine goes back to the last complete one.
     *
     * @throws ReleaseNotFoundException
     */
    public function handle(string $repository): Release
    {
        $release = Release::query()->rolling($repository)->first();
        if (is_null($release)) {
            throw new ReleaseNotFoundException("Repository '$repository' has no rolling or held release.");
        }
        $release->update(['state' => ReleaseState::ROLLED_BACK]);

        return $release;
    }
}
