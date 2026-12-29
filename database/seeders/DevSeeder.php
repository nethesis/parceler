<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DevSeeder extends Seeder
{
    /**
     * Fills the database with sample data, for development only.
     */
    public function run(): void
    {
        $this->call([
            ReleaseSeeder::class,
            TicketOverrideSeeder::class,
            AuditLogSeeder::class,
        ]);
    }
}
