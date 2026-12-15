<?php

use App\Models\TicketOverride;

use function Pest\Laravel\artisan;

it('gives the machine a fixed ticket', function () {
    artisan('release:ticket NETH-1 0')->assertSuccessful();

    expect(TicketOverride::tickets())->toBe(['NETH-1' => 0]);
});

it('clears the ticket of the machine when none is given', function () {
    TicketOverride::factory()->create(['system_id' => 'NETH-1']);
    expect(TicketOverride::tickets())->toHaveKey('NETH-1');

    artisan('release:ticket NETH-1')->assertSuccessful();

    expect(TicketOverride::tickets())->toBe([]);
});

it('rejects a ticket outside 0-99', function (string $ticket) {
    artisan("release:ticket NETH-1 $ticket")->assertFailed();

    expect(TicketOverride::count())->toBe(0);
})->with([
    'above 99' => ['100'],
    'not a number' => ['first'],
]);
