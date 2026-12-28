<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class AdminSeeder extends Seeder
{
    /**
     * Create the admin account when there are no users.
     */
    public function run(): void
    {
        $email = config('auth.admin.email');
        $password = config('auth.admin.password');

        if (blank($email) || blank($password)) {
            throw new RuntimeException('ADMIN_EMAIL and ADMIN_PASSWORD must be set to create the admin.');
        }

        if (User::query()->doesntExist()) {
            User::create(['name' => 'Admin', 'email' => $email, 'password' => $password]);
        }
    }
}
