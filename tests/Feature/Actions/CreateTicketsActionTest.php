<?php

use App\Actions\CreateTicketsAction;
use App\Models\TicketOverride;
use Illuminate\Database\UniqueConstraintViolationException;

it('gives the same ticket to every system', function () {
    // caches that the system has no ticket
    expect(TicketOverride::ticketFor('NETH-1'))->toBeNull();

    (new CreateTicketsAction)->handle([
        ['system_key' => 'NETH-1', 'fqdn' => 'fw.example.com', 'organization' => 'ACME'],
        ['system_key' => 'NETH-2', 'fqdn' => null, 'organization' => null],
    ], 5, 'Pilot group');

    expect(TicketOverride::query()->get(['system_id', 'fqdn', 'organization', 'ticket', 'description'])->toArray())->toBe([
        ['system_id' => 'NETH-1', 'fqdn' => 'fw.example.com', 'organization' => 'ACME', 'ticket' => 5, 'description' => 'Pilot group'],
        ['system_id' => 'NETH-2', 'fqdn' => null, 'organization' => null, 'ticket' => 5, 'description' => 'Pilot group'],
    ])->and(TicketOverride::ticketFor('NETH-1'))->toBe(5);
});

it('saves nothing when a system already has a ticket', function () {
    TicketOverride::factory()->create(['system_id' => 'NETH-2', 'ticket' => 80]);

    expect(fn () => (new CreateTicketsAction)->handle([
        ['system_key' => 'NETH-1', 'fqdn' => null, 'organization' => null],
        ['system_key' => 'NETH-2', 'fqdn' => null, 'organization' => null],
    ], 5, null))->toThrow(UniqueConstraintViolationException::class);

    expect(TicketOverride::query()->pluck('ticket', 'system_id')->all())->toBe(['NETH-2' => 80]);
});
