<?php

//
// Copyright (C) 2026 Nethesis S.r.l.
// SPDX-License-Identifier: AGPL-3.0-or-later
//

namespace App\Observers;

use App\Models\Release;
use App\Models\ReleaseChange;
use Illuminate\Support\Facades\Cache;

class ReleaseObserver
{
    /**
     * Handle the Release "saved" event.
     */
    public function saved(Release $release): void
    {
        Cache::forget(Release::cacheKey($release->repository));

        if ($release->wasRecentlyCreated || $release->wasChanged(['snapshot_id', 'state', 'percentage'])) {
            ReleaseChange::create([
                'release_id' => $release->id,
                'snapshot_id' => $release->snapshot_id,
                'state' => $release->state,
                'percentage' => $release->percentage,
            ]);
        }
    }

    /**
     * Handle the Release "deleted" event.
     */
    public function deleted(Release $release): void
    {
        Cache::forget(Release::cacheKey($release->repository));
    }
}
