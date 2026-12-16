<?php

namespace App\Observers;

use App\Models\Release;
use Illuminate\Support\Facades\Cache;

class ReleaseObserver
{
    /**
     * Handle the Release "saved" event.
     */
    public function saved(Release $release): void
    {
        Cache::forget(Release::cacheKey($release->repository));
    }

    /**
     * Handle the Release "deleted" event.
     */
    public function deleted(Release $release): void
    {
        Cache::forget(Release::cacheKey($release->repository));
    }
}
