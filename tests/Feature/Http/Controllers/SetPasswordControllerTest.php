<?php

use App\Actions\CreatePasswordLinkAction;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Laravel\post;
use function Pest\Laravel\travel;
use function Pest\Laravel\withoutVite;

beforeEach(function () {
    withoutVite();
});

it('opens the page of a password link', function () {
    $user = User::factory()->create(['email' => 'alice+office@example.com']);

    get((new CreatePasswordLinkAction)->handle($user)['url'])->assertInertia(fn (Assert $page) => $page
        ->component('auth/SetPassword')
        ->where('email', 'alice+office@example.com')
        ->has('token'));
});

it('redirects signed in users to the dashboard', function () {
    actingAs(User::factory()->create())->get('/set-password/token')->assertRedirect('/dashboard');
});

it('sets the password within 24 hours, only once', function () {
    $user = User::factory()->create();
    $values = [
        'token' => Password::createToken($user),
        'email' => $user->email,
        'password' => 'New-passw0rd',
        'password_confirmation' => 'New-passw0rd',
    ];
    travel(1439)->minutes();

    post('/set-password', $values)
        ->assertRedirect('/login')
        ->assertInertiaFlash('passwordSet', true);
    expect(Hash::check('New-passw0rd', $user->refresh()->password))->toBeTrue();

    post('/set-password', [...$values, 'password' => 'Other-passw0rd', 'password_confirmation' => 'Other-passw0rd'])
        ->assertSessionHasErrors(['token' => 'This link has expired or has already been used. Ask for a new one.']);
    expect(Hash::check('New-passw0rd', $user->refresh()->password))->toBeTrue();
});

it('refuses a link that does not work anymore', function (Closure $breakLink) {
    $user = User::factory()->create();
    $token = Password::createToken($user);
    $breakLink($user);

    post('/set-password', [
        'token' => $token,
        'email' => $user->email,
        'password' => 'New-passw0rd',
        'password_confirmation' => 'New-passw0rd',
    ])->assertSessionHasErrors('token');

    expect(Hash::check('New-passw0rd', User::withTrashed()->sole()->password))->toBeFalse();
})->with([
    'expired' => fn () => travel(1441)->minutes(),
    'replaced by a newer one' => fn (User $user) => Password::createToken($user),
    'of a deleted user' => fn (User $user) => $user->delete(),
]);

it('rejects a password that is weak or not confirmed', function (string $password, string $confirmation) {
    $user = User::factory()->create();

    post('/set-password', [
        'token' => Password::createToken($user),
        'email' => $user->email,
        'password' => $password,
        'password_confirmation' => $confirmation,
    ])->assertSessionHasErrors('password');

    expect($user->fresh()->password)->toBe($user->password);
})->with([
    'short' => ['Sh0rt-1', 'Sh0rt-1'],
    'without uppercase letters' => ['no-upperc4se', 'no-upperc4se'],
    'without lowercase letters' => ['NO-LOWERC4SE', 'NO-LOWERC4SE'],
    'without numbers' => ['No-number', 'No-number'],
    'without symbols' => ['N0symbols', 'N0symbols'],
    'not confirmed' => ['New-passw0rd', 'Other-passw0rd'],
]);
