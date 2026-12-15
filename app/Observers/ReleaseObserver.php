<?php

namespace App\Observers;

use App\Models\Release;

class ReleaseObserver
{
    /**
     * Handle the Release "saved" event.
     */
    public function saved(Release $release): void
    {
        Release::cacheChain($release->repository);
    }
}
