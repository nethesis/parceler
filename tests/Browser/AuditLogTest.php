<?php

use App\Models\TicketOverride;
use App\Models\User;

use function Pest\Laravel\actingAs;

it('filters the events and resets the filters', function () {
    TicketOverride::factory()->create(['system_id' => 'NETH-1']);
    actingAs(User::factory()->create(['name' => 'Alice']));

    visit('/dashboard')
        ->click('Audit log')
        ->assertPathIs('/audit-log')
        ->assertSee('1 - 2 of 2')
        ->assertSeeIn('[role=grid]', 'User created')
        ->click('button[aria-haspopup=menu]:has-text("Event")')
        ->click('label:has-text("Tickets")')
        ->assertSee('1 - 1 of 1')
        ->assertSeeIn('[role=grid]', 'NETH-1')
        ->fill('[placeholder="Filter events"]', 'NETH-2')
        ->assertQueryStringHas('search', 'NETH-2')
        ->assertSee('No events found')
        ->click('Reset filters')
        ->assertSee('1 - 2 of 2')
        ->assertQueryStringMissing('search')
        ->assertNoSmoke();
});
