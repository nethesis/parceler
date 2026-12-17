<?php

namespace App\Observers;

use App\Models\TicketOverride;
use Illuminate\Support\Facades\Cache;

class TicketOverrideObserver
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
