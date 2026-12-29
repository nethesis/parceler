<?php

use App\Models\User;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertSoftDeleted;

it('edits and deletes a user', function () {
    $user = User::factory()->create(['name' => 'Alice', 'email' => 'alice@example.com']);
    actingAs(User::factory()->create(['name' => 'Bob', 'email' => 'bob@example.com']));

    $page = visit('/users')
        ->assertSeeIn('[role=grid]', 'Bob (you)')
        ->click('[role=grid] button:has-text("Open menu") >> nth=0')
        ->click('Edit')
        ->assertValue('form input >> nth=0', 'Alice')
        ->fill('form input >> nth=1', 'bob@example.com')
        ->click('form button[type=submit]')
        ->assertSee('This email is already used by another user, or by a deleted one')
        ->fill('form input >> nth=0', 'Alice Fox')
        ->fill('form input >> nth=1', 'fox@example.com')
        ->click('form button[type=submit]')
        ->assertSeeIn('[role=grid]', 'fox@example.com')
        ->assertMissing('form button[type=submit]')
        ->assertSee('User Alice Fox has been updated.')
        ->click('[role=status] button');
    expect($user->refresh()->name)->toBe('Alice Fox')
        ->and($user->email)->toBe('fox@example.com');

    $page->click('[role=grid] button:has-text("Open menu") >> nth=0')
        ->click('Delete')
        ->assertSee('User Alice Fox will be deleted')
        ->click('[role=dialog] button:has-text("Delete")')
        ->assertSee('User Alice Fox has been deleted.')
        ->assertDontSeeIn('[role=grid]', 'Alice Fox')
        ->assertNoSmoke();
    assertSoftDeleted($user);
});

it('creates a user, who sets the password from the link and signs in', function () {
    actingAs(User::factory()->create(['name' => 'Bob']));

    $page = visit('/users')
        ->click('Create user')
        ->fill('form input >> nth=0', 'Alice')
        ->fill('form input >> nth=1', 'alice@example.com')
        ->click('form button[type=submit]')
        ->assertSee('Send this link to Alice')
        ->assertNoSmoke();
    $url = $page->value('[role=dialog] input');
    $page->click('[role=dialog] button:has-text("Close") >> nth=-1')
        ->assertDontSee('Send this link to Alice')
        ->assertSeeIn('[role=grid]', 'alice@example.com')
        ->click('Open account menu')
        ->click('Sign out')
        ->assertPathIs('/');

    $page->navigate(parse_url($url, PHP_URL_PATH).'?'.parse_url($url, PHP_URL_QUERY))
        ->assertValue('input[type=email]', 'alice@example.com')
        ->fill('input[autocomplete=new-password] >> nth=0', 'New-passw0rd')
        ->fill('input[autocomplete=new-password] >> nth=1', 'New-passw0rd')
        ->click('form button[type=submit]')
        ->assertPathIs('/login')
        ->assertSee('Sign in with your new password.')
        ->fill('input[type=email]', 'alice@example.com')
        ->fill('input[type=password]', 'New-passw0rd')
        ->click('form button[type=submit]')
        ->assertSee('Welcome, Alice')
        ->assertNoSmoke();
});
