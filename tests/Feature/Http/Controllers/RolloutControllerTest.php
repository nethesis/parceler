<?php

use App\Models\Release;
use App\Models\User;
use App\ReleaseState;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\post;

beforeEach(function () {
    config(['repositories.repositories.nethsecurity.rollout.steps' => [5, 10, 25, 50, 100]]);
});

it('requires signing in to change the rollout', function (string $action) {
    $release = Release::factory()->create(['repository' => 'nethsecurity']);

    post("/releases/nethsecurity/$action")->assertRedirect('/login');

    expect($release->refresh()->state)->toBe(ReleaseState::ROLLING);
})->with(['hold', 'resume', 'push', 'rollback', 'override']);

it('holds the rolling release', function () {
    $release = Release::factory()->create(['repository' => 'nethsecurity', 'percentage' => 25]);

    actingAs(User::factory()->create())->from('/releases?page=2')->post('/releases/nethsecurity/hold')
        ->assertRedirect('/releases?page=2')
        ->assertInertiaFlash('toast', [
            'kind' => 'success',
            'title' => 'releases.release_held',
            'description' => 'releases.release_held_description',
            'params' => ['percentage' => 25],
        ]);

    expect($release->refresh()->state)->toBe(ReleaseState::HELD);
});

it('resumes the held release', function () {
    $release = Release::factory()->held()->create(['repository' => 'nethsecurity']);

    actingAs(User::factory()->create())->from('/releases?page=2')->post('/releases/nethsecurity/resume')
        ->assertRedirect('/releases?page=2')
        ->assertInertiaFlash('toast.kind', 'success')
        ->assertInertiaFlash('toast.title', 'releases.release_resumed');

    expect($release->refresh()->state)->toBe(ReleaseState::ROLLING);
});

it('goes back with an error when the release completed in the meantime', function (string $action) {
    $release = Release::factory()->complete()->create(['repository' => 'nethsecurity']);

    actingAs(User::factory()->create())->from('/releases')->post("/releases/nethsecurity/$action", ['percentage' => 50])
        ->assertRedirect('/releases')
        ->assertInertiaFlash('toast.kind', 'error')
        ->assertInertiaFlash('toast.title', "releases.cannot_{$action}_release");

    expect($release->refresh()->state)->toBe(ReleaseState::COMPLETE);
})->with(['hold', 'resume', 'push', 'rollback', 'override']);

it('pushes the rolling release to the percentage', function () {
    $release = Release::factory()->create(['repository' => 'nethsecurity', 'percentage' => 25]);

    actingAs(User::factory()->create())->from('/releases?page=2')->post('/releases/nethsecurity/push', ['percentage' => '40'])
        ->assertRedirect('/releases?page=2')
        ->assertInertiaFlash('toast.kind', 'success')
        ->assertInertiaFlash('toast.params', ['percentage' => 40]);

    expect($release->refresh())
        ->state->toBe(ReleaseState::ROLLING)
        ->percentage->toBe(40);
});

it('goes back with an error when the release already reached the percentage', function () {
    $release = Release::factory()->create(['repository' => 'nethsecurity', 'percentage' => 25]);

    actingAs(User::factory()->create())->from('/releases')->post('/releases/nethsecurity/push', ['percentage' => 25])
        ->assertRedirect('/releases')
        ->assertInertiaFlash('toast.title', 'releases.cannot_push_release');

    expect($release->refresh()->percentage)->toBe(25);
});

it('refuses to push to an invalid percentage', function (mixed $percentage) {
    $release = Release::factory()->create(['repository' => 'nethsecurity', 'percentage' => 25]);

    actingAs(User::factory()->create())->post('/releases/nethsecurity/push', ['percentage' => $percentage])
        ->assertSessionHasErrors('percentage');

    expect($release->refresh()->percentage)->toBe(25);
})->with([null, 'half', 0, 101]);

it('rolls back the rolling release', function () {
    $release = Release::factory()->create(['repository' => 'nethsecurity', 'percentage' => 25]);

    actingAs(User::factory()->create())->from('/releases?page=2')->post('/releases/nethsecurity/rollback')
        ->assertRedirect('/releases?page=2')
        ->assertInertiaFlash('toast.kind', 'success')
        ->assertInertiaFlash('toast.title', 'releases.release_rolled_back');

    expect($release->refresh()->state)->toBe(ReleaseState::ROLLED_BACK);
});

it('overrides the rolling release with the waiting one', function () {
    $release = Release::factory()->create(['repository' => 'nethsecurity', 'percentage' => 25]);
    $waiting = Release::factory()->waiting()->create(['repository' => 'nethsecurity']);

    actingAs(User::factory()->create())->from('/releases?page=2')->post('/releases/nethsecurity/override')
        ->assertRedirect('/releases?page=2')
        ->assertInertiaFlash('toast.kind', 'success')
        ->assertInertiaFlash('toast.params', ['percentage' => 5]);

    expect($release->refresh())
        ->snapshot_id->toBe($waiting->snapshot_id)
        ->percentage->toBe(5);
});
