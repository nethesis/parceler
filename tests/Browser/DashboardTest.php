<?php

use App\Models\Release;
use App\Models\User;

use function Pest\Laravel\actingAs;

it('greets the user and links the rollout to the releases', function () {
    Release::factory()->held()->create(['percentage' => 25]);
    actingAs(User::factory()->create(['name' => 'Alice Fox']));

    visit('/dashboard')
        ->assertSee('Welcome, Alice Fox')
        ->assertSee('25%')
        ->assertSee('Held')
        ->assertSee('Paused while the release is held.')
        ->assertSee('No release waiting.')
        ->assertNoSmoke()
        ->click('Go to Releases')
        ->assertPathIs('/releases');
});
