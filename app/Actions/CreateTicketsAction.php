<?php

//
// Copyright (C) 2026 Nethesis S.r.l.
// SPDX-License-Identifier: AGPL-3.0-or-later
//

namespace App\Actions;

use App\Models\TicketOverride;
use Illuminate\Support\Facades\DB;

class CreateTicketsAction
{
    /**
     * Gives the same fixed ticket to all the systems, or to none if one can't be saved.
     *
     * @param  array<int, array{system_key: string, fqdn: string|null, organization: string|null}>  $systems
     */
    public function handle(array $systems, int $ticket, ?string $description): void
    {
        DB::transaction(function () use ($systems, $ticket, $description) {
            foreach ($systems as $system) {
                TicketOverride::create([
                    'system_id' => $system['system_key'],
                    'fqdn' => $system['fqdn'],
                    'organization' => $system['organization'],
                    'ticket' => $ticket,
                    'description' => $description,
                ]);
            }
        });
    }
}
