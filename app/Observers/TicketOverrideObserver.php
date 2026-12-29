<?php

//
// Copyright (C) 2026 Nethesis S.r.l.
// SPDX-License-Identifier: AGPL-3.0-or-later
//

namespace App\Observers;

use App\Models\TicketOverride;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;
use Illuminate\Support\Facades\Cache;

class TicketOverrideObserver implements ShouldHandleEventsAfterCommit
{
    /**
     * Handle the TicketOverride "saved" event.
     */
    public function saved(TicketOverride $ticketOverride): void
    {
        Cache::forget(TicketOverride::cacheKey($ticketOverride->system_id));
    }

    /**
     * Handle the TicketOverride "deleted" event.
     */
    public function deleted(TicketOverride $ticketOverride): void
    {
        Cache::forget(TicketOverride::cacheKey($ticketOverride->system_id));
    }
}
