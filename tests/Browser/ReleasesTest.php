<?php

use App\Models\Release;
use App\Models\Snapshot;
use App\Models\User;
use App\ReleaseState;
use Illuminate\Support\Carbon;

use function Pest\Laravel\actingAs;

it('filters the past releases by status and resets the filter', function () {
    Release::factory()->create(['percentage' => 25, 'state' => ReleaseState::ROLLED_BACK]);
    Release::factory()->complete()->count(2)->create(['repository' => 'nethsecurity']);
    actingAs(User::factory()->create());

    visit('/releases')
        ->assertSeeIn('[role=grid]', '25%')
        ->assertSeeIn('[role=grid]', '100%')
        ->click('Open filter')
        ->click('label:has-text("Rolled back")')
        ->assertSee('1 - 1 of 1')
        ->assertDontSeeIn('[role=grid]', '100%')
        ->click('Reset filters')
        ->assertSee('1 - 2 of 2')
        ->assertSeeIn('[role=grid]', '100%')
        ->assertNoSmoke();
});

it('stays on the page the url points to', function () {
    Release::factory()->complete()->count(12)->create(['repository' => 'nethsecurity']);
    actingAs(User::factory()->create());

    visit('/releases?page=2')
        ->assertSee('11 - 11 of 11')
        ->wait(1)
        ->assertSee('11 - 11 of 11')
        ->assertQueryStringMissing('per_page');
});

it('holds and resumes the rolling release', function () {
    $release = Release::factory()->create(['repository' => 'nethsecurity', 'percentage' => 25]);
    actingAs(User::factory()->create());

    $page = visit('/releases')
        ->click('Hold release')
        ->assertSee('Resume release')
        ->assertSee('The release stays at 25% until it is resumed.');
    expect($release->refresh()->state)->toBe(ReleaseState::HELD);

    $page->click('Resume release')
        ->assertSee('Hold release')
        ->assertSee('Release resumed')
        ->assertNoSmoke();
    expect($release->refresh()->state)->toBe(ReleaseState::ROLLING);
});

it('shows and filters the dates in the language and timezone of the browser, with the UTC one on hover', function () {
    $pulledAt = Carbon::parse('2026-12-02 03:00', 'UTC')->setTimezone(config('app.timezone'));
    Snapshot::factory()->create(['started_at' => $pulledAt]);
    actingAs(User::factory()->create());

    visit('/releases?from=2026-12-01&to=2026-12-01&timezone=America/New_York')
        ->withTimezone('America/New_York')
        ->withLocale('it-IT')
        ->assertSeeIn('[role=grid]', '1 dic 2026, 22:00')
        ->hover('[role=grid] time[datetime]')
        ->assertSee('2 dic 2026, 03:00 UTC')
        ->click('button[aria-haspopup=menu]:has-text("Status")')
        ->click('label:has-text("Replaced")')
        ->assertQueryStringHas('timezone', 'America/New_York')
        ->assertSeeIn('[role=grid]', '1 dic 2026, 22:00')
        ->assertNoSmoke();
});
