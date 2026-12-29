<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertAuthenticatedAs;
use function Pest\Laravel\assertGuest;
use function Pest\Laravel\get;
use function Pest\Laravel\post;
use function Pest\Laravel\withoutVite;

beforeEach(function () {
    withoutVite();
});

it('renders the login page', function () {
    get('/login')->assertInertia(fn (Assert $page) => $page->component('auth/Login'));
});

it('signs in with valid credentials', function () {
    $user = User::factory()->create();

    post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect('/dashboard');

    assertAuthenticatedAs($user);
});

it('rejects a wrong password', function () {
    $user = User::factory()->create();

    post('/login', ['email' => $user->email, 'password' => 'wrong'])
        ->assertSessionHasErrors('email');

    assertGuest();
});

it('rejects a deleted user', function () {
    $user = User::factory()->trashed()->create();

    post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');

    assertGuest();
});

it('locks out after too many failed attempts', function () {
    $user = User::factory()->create();

    foreach (range(1, 5) as $attempt) {
        post('/login', ['email' => $user->email, 'password' => 'wrong']);
    }

    post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect()
        ->assertSessionHasErrors('email');

    assertGuest();
});

it('signs out', function () {
    actingAs(User::factory()->create());

    post('/logout')->assertRedirect('/');

    assertGuest();
});

it('has no registration', function () {
    get('/register')->assertNotFound();
});

it('redirects guests from the dashboard to the login page', function () {
    get('/dashboard')->assertRedirect('/login');
});

it('renders the dashboard with the signed in user', function () {
    actingAs(User::factory()->create(['name' => 'Admin', 'email' => 'admin@example.com']));

    get('/dashboard')->assertInertia(fn (Assert $page) => $page
        ->component('Dashboard')
        ->where('auth.user', ['name' => 'Admin', 'email' => 'admin@example.com']));
});
