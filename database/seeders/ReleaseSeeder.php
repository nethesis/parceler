<?php

namespace Database\Seeders;

use App\Events\SnapshotReady;
use App\Models\Release;
use App\Models\ReleaseChange;
use App\Models\Snapshot;
use App\ReleaseState;
use App\SnapshotState;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;

class ReleaseSeeder extends Seeder
{
    private const REPOSITORY = 'sample';

    private const PACKAGES = [
        'adblock', 'busybox', 'curl', 'dnsmasq-full', 'dropbear', 'firewall4', 'haproxy', 'mwan3', 'netifyd', 'openvpn', 'snort3', 'strongswan',
    ];

    /**
     * Replays the last 90 days of releases of a sample repository, for development only.
     */
    public function run(): void
    {
        // only for this run, so the commands never touch the releases of the real repositories
        config(['repositories.repositories' => [
            self::REPOSITORY => ['rollout' => ['steps' => [0, 5, 10, 25, 50, 100], 'nights' => ['tue', 'wed', 'thu']]],
        ]]);

        $snapshots = Snapshot::where('repository', self::REPOSITORY)->pluck('id');
        ReleaseChange::whereIn('snapshot_id', $snapshots)->delete();
        Release::where('repository', self::REPOSITORY)->delete();
        Snapshot::whereKey($snapshots)->delete();

        $today = today();
        foreach (range(90, 1) as $daysAgo) {
            $day = $today->copy()->subDays($daysAgo);

            if ($daysAgo % 4 === 2) {
                Carbon::setTestNow($day);
                $this->pull();
            }

            Carbon::setTestNow($day->copy()->setTime(2, 0));
            Artisan::call('release:step');

            // these fail without a release to act on, leaving that day as it is
            Carbon::setTestNow($day->copy()->setTime(10, 30));
            if ($daysAgo % 20 === 5) {
                Artisan::call('release:rollback', ['repository' => self::REPOSITORY]);
            }
            if ($daysAgo % 20 === 13) {
                Artisan::call('release:override', ['repository' => self::REPOSITORY]);
            }
        }

        // the last rollback can leave no rollout night to start the waiting release
        if (Release::query()->rolling(self::REPOSITORY)->doesntExist()) {
            Release::query()->waiting(self::REPOSITORY)->first()->update(['percentage' => 5, 'state' => ReleaseState::ROLLING]);
        }
        Carbon::setTestNow();
    }

    private function pull(): void
    {
        $snapshot = Snapshot::create([
            'repository' => self::REPOSITORY,
            'started_at' => now(),
            'path' => self::REPOSITORY.'/'.now()->format('YmdHis'),
            'state' => SnapshotState::READY,
            'manifest' => $this->manifest(Snapshot::where('repository', self::REPOSITORY)->count()),
        ]);
        SnapshotReady::dispatch($snapshot);
    }

    /**
     * Made up files of two versions: each pull updates one package and the indexes, every sixth one brings a new version.
     *
     * @return array<string, array{size: int, etag: string}>
     */
    private function manifest(int $pull): array
    {
        $latest = intdiv($pull, 6) + 1;
        $manifest = ['latest_release' => ['size' => 6, 'etag' => md5("$latest")]];

        foreach ([$latest - 1, $latest] as $minor) {
            $directory = "8.$minor.0/packages/x86_64/base";
            $manifest["$directory/packages.adb"] = ['size' => 20000 + $pull, 'etag' => md5("$pull")];
            foreach (self::PACKAGES as $index => $package) {
                $revision = intdiv($pull + $index, count(self::PACKAGES)) + 1;
                $path = "$directory/$package-1.0-r$revision.apk";
                $manifest[$path] = ['size' => crc32($path) % 1000000, 'etag' => md5($path)];
            }
        }
        ksort($manifest);

        return $manifest;
    }
}
