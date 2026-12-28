<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertGuest;
use function Pest\Laravel\get;
use function Pest\Laravel\put;
use function Pest\Laravel\withoutVite;

beforeEach(function () {
    withoutVite();
});

it('requires signing in', function () {
    get('/account')->assertRedirect('/login');
    put('/account/password')->assertRedirect('/login');
});

it('shows the account', function () {
    actingAs(User::factory()->create())->get('/account')
        ->assertInertia(fn (Assert $page) => $page->component('Account'));
});

it('changes only the password of the signed in user', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();

    actingAs($user)->from('/account')
        ->put('/account/password', [
            'current_password' => 'password',
            'password' => 'New-passw0rd',
            'password_confirmation' => 'New-passw0rd',
        ])
        ->assertRedirect('/account')
        ->assertInertiaFlash('toast', [
            'kind' => 'success',
            'title' => 'account.password_changed',
            'description' => 'account.password_changed_description',
        ]);

    expect(Hash::check('New-passw0rd', $user->fresh()->password))->toBeTrue()
        ->and($other->fresh()->password)->toBe($other->password);
});

it('rejects a wrong current password or a new one that is not confirmed', function (array $values, string $field) {
    $user = User::factory()->create();

    actingAs($user)->put('/account/password', [
        'current_password' => 'password',
        'password' => 'New-passw0rd',
        'password_confirmation' => 'New-passw0rd',
        ...$values,
    ])->assertSessionHasErrors($field);

    expect($user->fresh()->password)->toBe($user->password);
})->with([
    'missing current password' => [['current_password' => ''], 'current_password'],
    'wrong current password' => [['current_password' => 'wrong'], 'current_password'],
    'not confirmed' => [['password_confirmation' => 'Other-passw0rd'], 'password'],
    'weak' => [['password' => 'new-password', 'password_confirmation' => 'new-password'], 'password'],
]);

it('cancels the pending password link when the password changes', function () {
    $user = User::factory()->create();
    $token = Password::createToken($user);

    actingAs($user)->put('/account/password', [
        'current_password' => 'password',
        'password' => 'New-passw0rd',
        'password_confirmation' => 'New-passw0rd',
    ])->assertSessionHasNoErrors();

    expect(Password::tokenExists($user, $token))->toBeFalse();
});

it('stays signed in after changing the password', function () {
    actingAs(User::factory()->create())->get('/account')->assertOk();

    put('/account/password', [
        'current_password' => 'password',
        'password' => 'New-passw0rd',
        'password_confirmation' => 'New-passw0rd',
    ])->assertSessionHasNoErrors();

    get('/account')->assertOk();
});

it('signs out a session when the password changes from another one', function () {
    $user = User::factory()->create();
    actingAs($user)->get('/account')->assertOk();

    $user->update(['password' => 'New-passw0rd']);

    get('/account')->assertRedirect('/login');
    assertGuest();
});
