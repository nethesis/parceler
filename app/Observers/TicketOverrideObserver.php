<?php

namespace App\Observers;

use App\Models\TicketOverride;

class TicketOverrideObserver
{
    /**
     * Handle the TicketOverride "saved" event.
     */
    public function saved(TicketOverride $ticketOverride): void
    {
        TicketOverride::cacheTickets();
    }

    /**
     * Handle the TicketOverride "deleted" event.
     */
    public function deleted(TicketOverride $ticketOverride): void
    {
        TicketOverride::cacheTickets();
    }
}
