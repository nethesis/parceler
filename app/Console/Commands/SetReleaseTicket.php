<?php

//
// Copyright (C) 2026 Nethesis S.r.l.
// SPDX-License-Identifier: AGPL-3.0-or-later
//

namespace App\Console\Commands;

use App\Models\TicketOverride;
use Illuminate\Console\Command;

class SetReleaseTicket extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'release:ticket {system_id} {ticket?}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Give a machine a fixed ticket from 0 (early access) to 99 (last) for every release, or clear it when none is given.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $systemId = $this->argument('system_id');
        if (is_null($this->argument('ticket'))) {
            TicketOverride::where('system_id', $systemId)->first()?->delete();
            $this->info("Cleared the ticket of '$systemId'.");

            return self::SUCCESS;
        }
        $ticket = filter_var($this->argument('ticket'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 99]]);
        if ($ticket === false) {
            $this->error('Ticket must be a number from 0 to 99.');

            return self::FAILURE;
        }
        TicketOverride::updateOrCreate(['system_id' => $systemId], ['ticket' => $ticket]);
        $this->info("'$systemId' gets ticket $ticket on every release.");

        return self::SUCCESS;
    }
}
