<?php

use App\Events\SnapshotReady;
use App\Jobs\PullRepository;
use App\Models\Snapshot;
use App\SnapshotState;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

use function Pest\Laravel\freezeTime;
use function Pest\Laravel\travel;

beforeEach(function () {
    config(['repositories.repositories' => [
        'nethsecurity' => [
            'upstream_prefix' => 'stable',
            'exclude_versions' => ['24.10.0'],
            'keep_versions' => 2,
        ],
    ]]);
});

it('mirrors the root files and the highest semver versions that are not excluded', function () {
    $upstream = Storage::fake('upstream');
    $local = Storage::fake('snapshots');
    $upstream->put('stable/latest_release', '8.9.0');
    foreach (['8.7.0', '8.8.1', '8.9.0', '24.10.0', '8-23.05.3-ns.1.0.0', '8.10.0-beta.1'] as $version) {
        $upstream->put("stable/$version/packages/packages.adb", "index $version");
    }

    PullRepository::dispatchSync('nethsecurity');

    $snapshot = Snapshot::sole();
    expect(array_keys($snapshot->manifest))->toBe([
        '8.10.0-beta.1/packages/packages.adb',
        '8.9.0/packages/packages.adb',
        'latest_release',
    ])
        ->and($local->get("$snapshot->path/latest_release"))->toBe('8.9.0')
        ->and($local->get("$snapshot->path/8.9.0/packages/packages.adb"))->toBe('index 8.9.0');
});

it('does not create a snapshot when upstream is unchanged', function () {
    $upstream = Storage::fake('upstream');
    Storage::fake('snapshots');
    $upstream->put('stable/8.9.0/packages/packages.adb', 'index');

    PullRepository::dispatchSync('nethsecurity');
    PullRepository::dispatchSync('nethsecurity');

    expect(Snapshot::count())->toBe(1);
});

it('creates a new snapshot reusing the local copy of unchanged files', function () {
    freezeTime();
    $upstream = Storage::fake('upstream');
    $local = Storage::fake('snapshots');
    $upstream->put('stable/8.9.0/packages/packages.adb', 'index');
    $upstream->put('stable/8.9.0/packages/ns-api.apk', 'unchanged');
    PullRepository::dispatchSync('nethsecurity');
    $previous = Snapshot::sole();
    // a local-only marker proves the next snapshot copies the file instead of downloading it
    $local->put("$previous->path/8.9.0/packages/ns-api.apk", 'local copy');
    $upstream->put('stable/8.9.0/packages/packages.adb', 'new index');

    travel(1)->day();
    PullRepository::dispatchSync('nethsecurity');

    $latest = Snapshot::latest('id')->first();
    expect($local->get("$latest->path/8.9.0/packages/packages.adb"))->toBe('new index')
        ->and($local->get("$latest->path/8.9.0/packages/ns-api.apk"))->toBe('local copy');
});

it('announces the new snapshot', function () {
    Event::fake([SnapshotReady::class]);
    $upstream = Storage::fake('upstream');
    Storage::fake('snapshots');
    $upstream->put('stable/8.9.0/packages/packages.adb', 'index');

    PullRepository::dispatchSync('nethsecurity');

    Event::assertDispatched(fn (SnapshotReady $event): bool => $event->snapshot->is(Snapshot::sole()));
});

it('retries on its own snapshot, leaving the unfinished ones of other pulls alone', function () {
    $upstream = Storage::fake('upstream');
    $local = Storage::fake('snapshots');
    $upstream->put('stable/8.9.0/packages/packages.adb', 'index');
    $job = new PullRepository('nethsecurity');
    $own = Snapshot::factory()->pulling()->create([
        'repository' => 'nethsecurity',
        'started_at' => $job->startedAt,
    ]);
    $local->put("$own->path/8.9.0/packages/packages.adb", 'partial');
    $other = Snapshot::factory()->pulling()->create([
        'repository' => 'nethsecurity',
        'started_at' => $job->startedAt->subDay(),
    ]);

    $job->handle();

    $ready = Snapshot::where('path', $own->path)->sole();
    expect($ready->state)->toBe(SnapshotState::READY)
        ->and($local->get("$ready->path/8.9.0/packages/packages.adb"))->toBe('index')
        ->and($other->fresh())->not->toBeNull();
});

it('deletes its own unfinished snapshot when it fails', function () {
    $local = Storage::fake('snapshots');
    $job = new PullRepository('nethsecurity');
    $unfinished = Snapshot::factory()->pulling()->create([
        'repository' => 'nethsecurity',
        'started_at' => $job->startedAt,
    ]);
    $local->put("$unfinished->path/8.9.0/packages/packages.adb", 'partial');

    $job->failed(null);

    expect($unfinished->fresh())->toBeNull()
        ->and($local->exists($unfinished->path))->toBeFalse();
});

it('ignores a pull of a repository that is already pending', function () {
    Queue::fake([PullRepository::class]);

    PullRepository::dispatch('nethsecurity');
    PullRepository::dispatch('nethsecurity');
    PullRepository::dispatch('other');

    Queue::assertPushed(PullRepository::class, 2);
    Queue::assertPushed(fn (PullRepository $job): bool => $job->repository === 'nethsecurity');
    Queue::assertPushed(fn (PullRepository $job): bool => $job->repository === 'other');
});
