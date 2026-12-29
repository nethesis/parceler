<?php

use App\Models\TicketOverride;
use App\Models\User;
use App\Services\MySystems;
use Illuminate\Http\Client\ConnectionException;
use Mockery\MockInterface;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\partialMock;

it('gives a ticket to systems selected on different pages and searches', function () {
    TicketOverride::factory()->create(['system_id' => 'NETH-2', 'ticket' => 80]);
    partialMock(MySystems::class, function (MockInterface $mock) {
        $system = fn (int $number): array => [
            'system_key' => "NETH-$number", 'name' => 'firewall', 'fqdn' => $number === 5 ? null : "fw-$number.example.com", 'organization' => 'ACME', 'version' => '8.7.1',
        ];
        $mock->shouldReceive('search')->with(null, [], 1, 10)->andReturn(['data' => [$system(1), $system(2)], 'total' => 12]);
        $mock->shouldReceive('search')->with(null, [], 2, 10)->andReturn(['data' => [$system(3), $system(4)], 'total' => 12]);
        $mock->shouldReceive('search')->with('five', [], 1, 10)->andReturn(['data' => [$system(5)], 'total' => 1]);
        $mock->shouldReceive('organizations')->andReturn([]);
    });
    actingAs(User::factory()->create());

    visit('/tickets')
        ->click('Add from My')
        ->assertSee('0 selected')
        ->assertButtonDisabled('Create tickets')
        // NETH-2 already has a ticket
        ->click('Select page')
        ->assertSee('1 selected')
        ->click('[aria-label="Go to next page"], button:has-text("Go to next page")')
        ->click('text=fw-4.example.com')
        ->assertSee('2 selected')
        ->fill('[placeholder="Search systems"]', 'five')
        // NETH-5 has no FQDN, its name is shown instead
        ->click('firewall')
        ->assertSee('3 selected')
        ->click('Create tickets')
        ->assertSeeIn('[role=dialog]', 'fw-1.example.com')
        ->fill('form input[inputmode=numeric]', '5')
        ->click('form button[type=submit]')
        ->assertSee('The tickets of 3 systems have been created.')
        ->assertPathIs('/tickets')
        ->assertSeeIn('[role=grid]', 'fw-4.example.com')
        ->assertNoSmoke();
    expect(TicketOverride::where('ticket', 5)->pluck('system_id')->all())->toBe(['NETH-1', 'NETH-4', 'NETH-5']);
});

it('says that the systems cannot be retrieved when My does not answer', function () {
    partialMock(MySystems::class, function (MockInterface $mock) {
        $mock->shouldReceive('search')->andThrow(new ConnectionException);
        $mock->shouldReceive('organizations')->andReturn([]);
    });
    actingAs(User::factory()->create());

    visit('/tickets/systems')
        ->assertSee('Cannot retrieve systems')
        ->assertNoSmoke();
});

it('filters by organization and keeps the filter after a reload', function () {
    partialMock(MySystems::class, function (MockInterface $mock) {
        $system = ['system_key' => 'NETH-1', 'name' => 'firewall', 'fqdn' => 'fw-1.example.com', 'organization' => 'ACME', 'version' => '8.7.1'];
        $mock->shouldReceive('search')->with(null, [], 1, 10)->andReturn(['data' => [$system], 'total' => 7]);
        $mock->shouldReceive('search')->with(null, ['org_1', 'org_2'], 1, 10)->andReturn(['data' => [$system], 'total' => 1]);
        $mock->shouldReceive('search')->with(null, ['org_1'], 1, 10)->andReturn(['data' => [$system], 'total' => 3]);
        $mock->shouldReceive('organizations')->andReturn([
            ['id' => 'org_1', 'name' => 'ACME & Sons', 'type' => 'reseller'],
            ['id' => 'org_2', 'name' => 'Umbrella', 'type' => 'customer'],
        ]);
    });
    actingAs(User::factory()->create());

    visit('/tickets/systems')
        ->assertSee('of 7')
        ->click('button[aria-haspopup=menu]:has-text("Assigned company")')
        ->click('ACME & Sons')
        ->assertSee('of 3')
        ->click('Umbrella')
        ->assertSee('1 - 1 of 1')
        ->refresh()
        ->assertSee('1 - 1 of 1')
        ->click('Reset filters')
        ->assertSee('of 7')
        ->assertNoSmoke();
});
