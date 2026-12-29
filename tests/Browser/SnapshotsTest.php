<?php

use App\Jobs\PullRepository;
use App\Models\Snapshot;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Queue;

use function Pest\Laravel\actingAs;

it('opens a snapshot, filters its files and goes back to the list', function () {
    Snapshot::factory()->create(['repository' => 'nethsecurity', 'started_at' => Carbon::parse('2026-12-01 00:00'), 'manifest' => [
        '8.8.1/kept.apk' => ['size' => 2048, 'etag' => 'a'],
        '8.8.1/removed.apk' => ['size' => 20, 'etag' => 'b'],
    ]]);
    Snapshot::factory()->create(['repository' => 'nethsecurity', 'started_at' => Carbon::parse('2026-12-02 00:00'), 'manifest' => [
        '8.8.1/kept.apk' => ['size' => 2048, 'etag' => 'a'],
        '8.9.0/added.apk' => ['size' => 30, 'etag' => 'c'],
    ]]);
    actingAs(User::factory()->create());

    visit('/snapshots')
        ->assertSee('1 - 2 of 2')
        ->click('[role=grid] button:has-text("Details") >> nth=0')
        ->assertSeeIn('[role=grid]', '8.9.0/added.apk')
        ->assertSee('1 - 3 of 3')
        ->click('button[aria-haspopup=menu]:has-text("Change")')
        ->click('label:has-text("Removed")')
        ->assertSee('1 - 1 of 1')
        ->assertSeeIn('[role=grid]', '8.8.1/removed.apk')
        ->fill('[placeholder="Filter files"]', 'kept')
        ->assertSee('No files found')
        ->assertQueryStringHas('search', 'kept')
        ->click('button:has-text("Reset filters") >> nth=0')
        ->assertSee('1 - 3 of 3')
        ->assertValue('[placeholder="Filter files"]', '')
        ->click('nav[aria-label="Breadcrumb"] a')
        ->assertSee('1 - 2 of 2')
        ->assertPathIs('/snapshots')
        ->assertNoSmoke();
});

it('requests a pull', function () {
    Queue::fake([PullRepository::class]);
    actingAs(User::factory()->create());

    visit('/snapshots')
        ->click('Pull now')
        ->assertSee('Pull requested')
        ->assertNoSmoke();

    Queue::assertPushed(PullRepository::class, 1);
});
