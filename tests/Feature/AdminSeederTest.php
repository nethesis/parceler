<?php

use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;

use function Pest\Laravel\seed;

beforeEach(function () {
    Config::set('auth.admin.email', 'admin@example.com');
    Config::set('auth.admin.password', 'secret-password');
});

it('creates the admin', function () {
    seed(AdminSeeder::class);

    $admin = User::sole();
    expect($admin->email)->toBe('admin@example.com')
        ->and(Hash::check('secret-password', $admin->password))->toBeTrue();
});

it('leaves an existing admin untouched', function () {
    $admin = User::factory()->create(['email' => 'admin@example.com', 'name' => 'Someone']);

    Config::set('auth.admin.password', 'another-password');
    seed(AdminSeeder::class);

    expect(User::count())->toBe(1)
        ->and($admin->fresh()->name)->toBe('Someone')
        ->and($admin->fresh()->password)->toBe($admin->password);
});

it('does not create the admin when another user exists', function () {
    $user = User::factory()->create(['email' => 'alice@example.com']);

    seed(AdminSeeder::class);

    expect(User::sole()->is($user))->toBeTrue();
});

it('fails without credentials', function () {
    Config::set('auth.admin.password', null);

    seed(AdminSeeder::class);
})->throws(RuntimeException::class);
