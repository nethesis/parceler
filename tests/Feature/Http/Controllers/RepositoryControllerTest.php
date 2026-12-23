<?php

use App\Models\Release;
use App\Models\Snapshot;
use App\Models\TicketOverride;
use App\Services\LicenceVerification;
use Illuminate\Support\Facades\Storage;
use Mockery\MockInterface;

use function Pest\Laravel\get;
use function Pest\Laravel\partialMock;
use function Pest\Laravel\withBasicAuth;

beforeEach(function () {
    config([
        'repositories.repositories' => [
            'nethsecurity' => ['upstream_prefix' => 'stable', 'exclude_versions' => [], 'keep_versions' => 2],
        ],
        'filesystems.disks.upstream.url' => 'https://updates.example.com',
    ]);
});

it('cannot access route without base auth', function () {
    get('/repository/enterprise/nethsecurity/8.9.0/packages/x86_64/base/packages.adb')
        ->assertUnauthorized()
        ->assertHeader('WWW-Authenticate', 'Basic');
    get('/repository/community/nethsecurity/8.9.0/packages/x86_64/base/packages.adb')
        ->assertUnauthorized()
        ->assertHeader('WWW-Authenticate', 'Basic');
});

describe('valid licence provided', function () {
    beforeEach(function () {
        partialMock(LicenceVerification::class, function (MockInterface $mock) {
            $mock->shouldReceive('communityCheck', 'enterpriseCheck')
                ->andReturnTrue();
        });
    });

    it('hands a mirrored file to nginx', function () {
        $snapshot = Release::factory()->complete()->for(Snapshot::factory()->state(['repository' => 'nethsecurity']))->create()->snapshot;
        Storage::fake('snapshots')->put("$snapshot->path/8.9.0/packages/x86_64/base/packages.adb", 'index');

        withBasicAuth(fake()->uuid(), '')
            ->get('/repository/community/nethsecurity/8.9.0/packages/x86_64/base/packages.adb')
            ->assertOk()
            ->assertHeader('X-Accel-Redirect', "/_snapshots/$snapshot->path/8.9.0/packages/x86_64/base/packages.adb")
            ->assertHeader('Content-Type', '');
    });

    it('serves a mirrored file directly in local', function () {
        app()->detectEnvironment(fn () => 'local');
        $snapshot = Release::factory()->complete()->for(Snapshot::factory()->state(['repository' => 'nethsecurity']))->create()->snapshot;
        Storage::fake('snapshots')->put("$snapshot->path/8.9.0/packages/x86_64/base/packages.adb", 'index');

        withBasicAuth(fake()->uuid(), '')
            ->get('/repository/community/nethsecurity/8.9.0/packages/x86_64/base/packages.adb')
            ->assertOk()
            ->assertHeaderMissing('X-Accel-Redirect')
            ->assertStreamedContent('index');
    });

    it('serves the snapshot of the machine ticket', function (int $ticket, string $expected) {
        $complete = Release::factory()->complete()->for(Snapshot::factory()->state(['repository' => 'nethsecurity']))->create();
        $rolling = Release::factory()->for(Snapshot::factory()->state(['repository' => 'nethsecurity']))->create(['percentage' => 5]);
        $paths = ['rolling' => $rolling->snapshot->path, 'complete' => $complete->snapshot->path];
        $local = Storage::fake('snapshots');
        foreach ($paths as $path) {
            $local->put("$path/latest_release", '8.9.0');
        }
        TicketOverride::factory()->create(['system_id' => 'NETH-1', 'ticket' => $ticket]);

        withBasicAuth('NETH-1', '')
            ->get('/repository/enterprise/nethsecurity/latest_release')
            ->assertHeader('X-Accel-Redirect', "/_snapshots/$paths[$expected]/latest_release");
    })->with([
        'below the bar' => [0, 'rolling'],
        'above the bar' => [99, 'complete'],
    ]);

    it('does not start a session on download', function () {
        $snapshot = Release::factory()->complete()->for(Snapshot::factory()->state(['repository' => 'nethsecurity']))->create()->snapshot;
        Storage::fake('snapshots')->put("$snapshot->path/8.9.0/packages/x86_64/base/packages.adb", 'index');

        withBasicAuth(fake()->uuid(), '')
            ->get('/repository/enterprise/nethsecurity/8.9.0/packages/x86_64/base/packages.adb')
            ->assertOk()
            ->assertCookieMissing(config('session.cookie'));
    });

    it('redirects to the upstream copy of a file that is not mirrored', function () {
        Release::factory()->complete()->for(Snapshot::factory()->state(['repository' => 'nethsecurity']))->create();
        Storage::fake('snapshots');

        withBasicAuth(fake()->uuid(), '')
            ->get('/repository/enterprise/nethsecurity/8.7.0/packages/x86_64/base/packages.adb')
            ->assertRedirect('https://updates.example.com/stable/8.7.0/packages/x86_64/base/packages.adb');
    });

    it('redirects to the upstream copy when no snapshot was pulled yet', function () {
        Storage::fake('snapshots');

        withBasicAuth(fake()->uuid(), '')
            ->get('/repository/enterprise/nethsecurity/latest_release')
            ->assertRedirect('https://updates.example.com/stable/latest_release');
    });

    it('returns 404 for a repository that is not configured', function () {
        withBasicAuth(fake()->uuid(), '')
            ->get('/repository/enterprise/missing/latest_release')
            ->assertNotFound();
    });
});

it('unauthorized if licence check fails', function () {
    partialMock(LicenceVerification::class, function (MockInterface $mock) {
        $mock->shouldReceive('communityCheck', 'enterpriseCheck')
            ->andReturnFalse();
    });
    $uuid = fake()->uuid();
    withBasicAuth($uuid, '')
        ->get('/repository/community/nethsecurity/8.9.0/packages/x86_64/base/packages.adb')
        ->assertUnauthorized();
    withBasicAuth($uuid, '')
        ->get('/repository/enterprise/nethsecurity/8.9.0/packages/x86_64/base/packages.adb')
        ->assertUnauthorized();
});
