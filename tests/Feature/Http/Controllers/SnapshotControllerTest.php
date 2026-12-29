<?php

use App\Jobs\PullRepository;
use App\Models\Snapshot;
use App\Models\User;
use App\SnapshotState;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Laravel\post;
use function Pest\Laravel\withoutVite;

beforeEach(function () {
    withoutVite();
});

/**
 * A snapshot with one file for each change from the previous one.
 */
function changedSnapshot(): Snapshot
{
    Snapshot::factory()->create(['repository' => 'nethsecurity', 'started_at' => Carbon::parse('2026-12-01 00:00'), 'manifest' => [
        '8.8.1/kept.apk' => ['size' => 10, 'etag' => 'a'],
        '8.8.1/removed.apk' => ['size' => 20, 'etag' => 'b'],
        'latest_release' => ['size' => 6, 'etag' => 'c'],
    ]]);

    return Snapshot::factory()->create(['repository' => 'nethsecurity', 'started_at' => Carbon::parse('2026-12-02 00:00'), 'manifest' => [
        '8.8.1/kept.apk' => ['size' => 10, 'etag' => 'a'],
        '8.10.0/added.apk' => ['size' => 30, 'etag' => 'd'],
        'latest_release' => ['size' => 6, 'etag' => 'e'],
    ]]);
}

it('requires signing in', function (string $url) {
    Snapshot::factory()->create(['id' => 1]);

    get($url)->assertRedirect('/login');
})->with(['/snapshots', '/snapshots/1']);

it('lists the snapshots in every state, newest first', function () {
    $deleted = Snapshot::factory()->create(['repository' => 'nethsecurity', 'started_at' => Carbon::parse('2026-12-01 00:00'), 'state' => SnapshotState::DELETED]);
    $pulling = Snapshot::factory()->pulling()->create(['repository' => 'nethsecurity', 'started_at' => Carbon::parse('2026-12-02 00:00')]);

    actingAs(User::factory()->create())->get('/snapshots')->assertInertia(fn (Assert $page) => $page
        ->component('Snapshots')
        ->where('snapshots.total', 2)
        ->where('snapshots.data', [
            ['id' => $pulling->id, 'repository' => 'nethsecurity', 'pulled_at' => $pulling->started_at->toISOString(), 'state' => 'pulling'],
            ['id' => $deleted->id, 'repository' => 'nethsecurity', 'pulled_at' => $deleted->started_at->toISOString(), 'state' => 'deleted'],
        ]));
});

it('compares the files with the previous snapshot of the same repository', function () {
    $snapshot = changedSnapshot();
    Snapshot::factory()->create(['repository' => 'other', 'started_at' => Carbon::parse('2026-12-01 12:00')]);

    actingAs(User::factory()->create())->get("/snapshots/$snapshot->id")->assertInertia(fn (Assert $page) => $page
        ->component('Snapshot')
        ->where('snapshot.repository', 'nethsecurity')
        ->where('previousPulledAt', Carbon::parse('2026-12-01 00:00')->toISOString())
        ->where('versions', ['8.10.0', '8.8.1'])
        ->where('files.total', 4)
        ->where('files.data', [
            ['path' => '8.10.0/added.apk', 'size' => 30, 'change' => 'added'],
            ['path' => '8.8.1/kept.apk', 'size' => 10, 'change' => 'unchanged'],
            ['path' => '8.8.1/removed.apk', 'size' => 20, 'change' => 'removed'],
            ['path' => 'latest_release', 'size' => 6, 'change' => 'changed'],
        ]));
});

it('skips the snapshots still being pulled when comparing', function () {
    Snapshot::factory()->pulling()->create(['repository' => 'nethsecurity']);
    $snapshot = Snapshot::factory()->create(['repository' => 'nethsecurity']);

    actingAs(User::factory()->create())->get("/snapshots/$snapshot->id")
        ->assertInertia(fn (Assert $page) => $page->where('previousPulledAt', null));
});

it('filters the files', function (string $query, array $paths) {
    $snapshot = changedSnapshot();

    actingAs(User::factory()->create())->get("/snapshots/$snapshot->id?$query")->assertInertia(fn (Assert $page) => $page
        ->where('files.total', count($paths))
        ->where('files.data', fn ($files) => $files->pluck('path')->all() === $paths)
        ->where('versions', ['8.10.0', '8.8.1']));
})->with([
    'by path, in any case' => ['search=KEPT', ['8.8.1/kept.apk']],
    'by version' => ['versions[]=8.8.1', ['8.8.1/kept.apk', '8.8.1/removed.apk']],
    'by change' => ['changes[]=added&changes[]=removed', ['8.10.0/added.apk', '8.8.1/removed.apk']],
    'by everything together' => ['search=apk&versions[]=8.8.1&changes[]=removed', ['8.8.1/removed.apk']],
]);

it('paginates the files', function () {
    $manifest = collect(range(10, 21))->mapWithKeys(fn (int $number): array => ["8.8.1/$number.apk" => ['size' => 1, 'etag' => 'a']]);
    $snapshot = Snapshot::factory()->create(['manifest' => $manifest->all()]);

    actingAs(User::factory()->create())->get("/snapshots/$snapshot->id?page=2")->assertInertia(fn (Assert $page) => $page
        ->where('files.total', 12)
        ->where('files.current_page', 2)
        ->where('files.data', fn ($files) => $files->pluck('path')->all() === ['8.8.1/20.apk', '8.8.1/21.apk']));
});

it('rejects an unknown change', function () {
    $snapshot = Snapshot::factory()->create();

    actingAs(User::factory()->create())->get("/snapshots/$snapshot->id?changes[]=moved")
        ->assertSessionHasErrors('changes.0');
});

it('requires signing in to request a pull', function () {
    Queue::fake([PullRepository::class]);

    post('/snapshots/pull')->assertRedirect('/login');

    Queue::assertNotPushed(PullRepository::class);
});

it('requests a pull of every configured repository', function () {
    config(['repositories.repositories' => ['nethsecurity' => [], 'other' => []]]);
    Queue::fake([PullRepository::class]);

    actingAs(User::factory()->create())->from('/snapshots?page=2')->post('/snapshots/pull')
        ->assertRedirect('/snapshots?page=2')
        ->assertInertiaFlash('toast.kind', 'success')
        ->assertInertiaFlash('toast.title', 'snapshots.pull_requested');

    Queue::assertPushed(PullRepository::class, 2);
    Queue::assertPushed(fn (PullRepository $job): bool => $job->repository === 'nethsecurity');
    Queue::assertPushed(fn (PullRepository $job): bool => $job->repository === 'other');
});
