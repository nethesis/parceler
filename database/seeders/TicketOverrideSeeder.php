<?php

namespace Database\Seeders;

use App\Models\TicketOverride;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class TicketOverrideSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Gives a fixed ticket to a few sample machines, enough to fill two pages, for development only.
     */
    public function run(): void
    {
        foreach ([0, 0, 4, 5, 10, 24, 25, 42, 50, 75, 98, 99] as $index => $ticket) {
            TicketOverride::updateOrCreate(['system_id' => 'NETH-SAMPLE-'.($index + 1)], [
                'ticket' => $ticket,
                'description' => $index % 2 ? null : 'Sample machine '.($index + 1),
            ]);
        }
    }
}
