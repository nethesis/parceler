<?php

use App\Models\Release;
use App\Models\TicketOverride;
use App\Models\User;

use function Pest\Laravel\actingAs;

it('creates, edits and deletes a ticket', function () {
    Release::factory()->create(['percentage' => 25]);
    actingAs(User::factory()->create());

    $page = visit('/tickets')
        ->assertSee('No tickets configured')
        ->click('Create ticket')
        ->assertSee('Current rollout: 25%')
        ->fill('form input >> nth=0', 'NETH-1')
        ->fill('form input[inputmode=numeric]', '5')
        ->click('form button[type=submit]')
        ->assertSeeIn('[role=grid]', 'NETH-1')
        ->assertMissing('form button[type=submit]')
        ->assertSee('The ticket of system NETH-1 has been created.')
        ->click('[role=status] button');
    expect(TicketOverride::ticketFor('NETH-1'))->toBe(5);

    $page->click('Create ticket')
        ->fill('form input >> nth=0', 'NETH-1')
        ->fill('form input[inputmode=numeric]', '7')
        ->click('form button[type=submit]')
        ->assertSee('This system key already has a ticket')
        ->click('form button:has-text("Cancel")')
        ->assertMissing('form button[type=submit]');

    $page->click('[role=grid] button:has-text("Open menu")')
        ->click('Edit')
        ->assertValue('form input >> nth=0', 'NETH-1')
        ->assertValue('form input[inputmode=numeric]', '5')
        ->fill('form input[inputmode=numeric]', '42')
        ->fill('form input >> nth=2', 'Main office')
        ->click('form button[type=submit]')
        ->assertSeeIn('[role=grid]', '42')
        ->assertSeeIn('[role=grid]', 'Main office')
        ->assertMissing('form button[type=submit]')
        ->assertSee('The ticket of system NETH-1 has been updated.')
        ->click('[role=status] button');
    expect(TicketOverride::ticketFor('NETH-1'))->toBe(42);

    $page->click('[role=grid] button:has-text("Open menu")')
        ->click('Delete')
        ->assertSee('The ticket of system NETH-1 will be deleted.')
        ->click('[role=dialog] button:has-text("Delete")')
        ->assertSee('No tickets configured')
        ->assertSee('The ticket of system NETH-1 has been deleted.')
        ->assertNoSmoke();
    expect(TicketOverride::count())->toBe(0);
});

it('filters the tickets and clears the filter', function () {
    TicketOverride::factory()->create(['system_id' => 'NETH-1', 'description' => 'Main office']);
    TicketOverride::factory()->create(['system_id' => 'NETH-2']);
    actingAs(User::factory()->create());

    visit('/tickets')
        ->fill('[placeholder="Filter tickets"]', 'main')
        ->assertSee('1 - 1 of 1')
        ->assertSeeIn('[role=grid]', 'NETH-1')
        ->assertQueryStringHas('search', 'main')
        ->fill('[placeholder="Filter tickets"]', 'branch')
        ->assertSee('No tickets found')
        ->click('Reset filters')
        ->assertSee('1 - 2 of 2')
        ->assertQueryStringMissing('search')
        ->assertNoSmoke();
});

it('keeps the drawer and the delete modal open until the server replies', function () {
    TicketOverride::factory()->create(['system_id' => 'NETH-1']);
    actingAs(User::factory()->create());

    $page = visit('/tickets');
    $page->script(<<<'JS'
        () => {
            const send = XMLHttpRequest.prototype.send;
            XMLHttpRequest.prototype.send = function (body) {
                window.releaseRequest = () => send.call(this, body);
            };
        }
        JS);

    $page->click('Create ticket')
        ->fill('form input >> nth=0', 'NETH-1')
        ->fill('form input[inputmode=numeric]', '7')
        ->click('form button[type=submit]')
        ->assertVisible('form button[type=submit][disabled]')
        ->keys('[role=dialog]', 'Escape')
        ->wait(0.5)
        ->assertVisible('form button[type=submit][disabled]');
    $page->script('() => window.releaseRequest()');
    $page->assertSee('This system key already has a ticket')
        ->click('form button:has-text("Cancel")');

    $page->click('[role=grid] button:has-text("Open menu")')
        ->click('Delete')
        ->click('[role=dialog] button:has-text("Delete")')
        ->assertVisible('[role=dialog] button[disabled]')
        ->keys('[role=dialog]', 'Escape')
        ->wait(0.5)
        ->assertSee('The ticket of system NETH-1 will be deleted.')
        ->assertNoSmoke();
});

it('looks up a system and gives it a ticket', function () {
    Release::factory()->create(['percentage' => 25]);
    actingAs(User::factory()->create());

    visit('/tickets')
        ->click('System lookup')
        ->fill('[role=dialog] form input', 'NETH-1')
        ->click('Look up')
        ->assertSee('picked for the current rollout')
        ->assertQueryStringHas('system', 'NETH-1')
        ->click('Create fixed ticket')
        ->assertScript('document.activeElement.inputMode', 'numeric')
        ->assertMissing('[role=dialog]:has-text("System lookup")')
        ->assertQueryStringMissing('system')
        ->assertValue('[role=dialog] form input >> nth=0', 'NETH-1')
        ->fill('[role=dialog] form input[inputmode=numeric]', '5')
        ->click('[role=dialog] form button[type=submit]')
        ->assertMissing('[role=dialog]')
        ->assertSeeIn('[role=grid]', 'NETH-1')
        ->click('System lookup')
        ->fill('[role=dialog] form input', 'NETH-1')
        ->click('Look up')
        ->assertSee('5, fixed')
        ->click('Edit ticket')
        ->assertScript('document.activeElement.inputMode', 'numeric')
        ->assertValue('[role=dialog] form input[inputmode=numeric]', '5')
        ->keys('[role=dialog] form input[inputmode=numeric]', 'Escape')
        ->assertMissing('[role=dialog]')
        ->assertNoSmoke();
});

it('opens a linked lookup and keeps the table filter when it closes', function () {
    actingAs(User::factory()->create());
    TicketOverride::factory()->create(['system_id' => 'NETH-1', 'ticket' => 5]);

    visit('/tickets?search=NETH&system=NETH-1')
        ->assertSee('5, fixed')
        ->assertScript('document.activeElement.value', 'NETH-1')
        ->click('[role=dialog] button:has-text("Close")')
        ->assertMissing('[role=dialog]')
        ->assertQueryStringMissing('system')
        ->assertQueryStringHas('search', 'NETH')
        ->click('Users')
        ->assertPathIs('/users')
        ->back()
        ->assertPathIs('/tickets')
        ->assertSeeIn('[role=grid]', 'NETH-1')
        ->assertMissing('[role=dialog]')
        ->assertNoSmoke();
});
