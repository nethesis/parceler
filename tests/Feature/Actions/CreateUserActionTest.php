<?php

use App\Actions\CreateUserAction;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

it('creates a user', function () {
    $user = (new CreateUserAction)->handle('Alice', 'alice@example.com');

    expect(User::sole()->is($user))->toBeTrue()
        ->and($user->name)->toBe('Alice')
        ->and($user->email)->toBe('alice@example.com');
});

it('brings back the deleted user with the same email, without the old password', function () {
    $deleted = User::factory()->trashed()->create([
        'name' => 'Alice',
        'email' => 'alice@example.com',
        'password' => 'old-password',
    ]);

    $user = (new CreateUserAction)->handle('Alice Fox', 'alice@example.com');

    expect($user->is($deleted))->toBeTrue();
    expect(User::sole()->name)->toBe('Alice Fox')
        ->and(Hash::check('old-password', User::sole()->password))->toBeFalse()
        ->and(User::sole()->remember_token)->not->toBe($deleted->remember_token);
});
