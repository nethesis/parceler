<?php

use App\Models\User;

it('signs in, lands on the dashboard and signs out', function () {
    $user = User::factory()->create(['name' => 'Admin', 'email' => 'admin@example.com']);

    visit('/dashboard')
        ->assertPathIs('/login')
        ->fill('input[type=email]', $user->email)
        ->fill('input[type=password]', 'password')
        ->click('button[type=submit]')
        ->waitForText('Dashboard')
        ->assertPathIs('/dashboard')
        ->assertNoSmoke()
        // Before the screenshot, which swaps every font for Arial
        ->assertScript('async () => { await document.fonts.ready; return [...document.fonts].some((font) => font.family === "Poppins" && font.status === "loaded"); }')
        ->assertScreenshotMatches()
        ->press('Open account menu')
        ->click('Sign out')
        ->assertPathIs('/');
});

it('shows the server error on a wrong password', function () {
    $user = User::factory()->create();

    visit('/login')
        ->fill('input[type=email]', $user->email)
        ->fill('input[type=password]', 'wrong-password')
        ->click('button[type=submit]')
        ->waitForText('Cannot sign in')
        ->assertSee('These credentials do not match our records.')
        ->assertPathIs('/login');
});
