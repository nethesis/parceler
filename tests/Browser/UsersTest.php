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
