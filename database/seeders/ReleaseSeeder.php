<?php

namespace Database\Seeders;

use App\Models\Release;
use App\Models\ReleaseChange;
use App\Models\Snapshot;
use App\ReleaseState;
use App\SnapshotState;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class ReleaseSeeder extends Seeder
{
    use WithoutModelEvents;

    private const REPOSITORY = 'sample';

    private const PACKAGES = [
        'adblock', 'busybox', 'curl', 'dnsmasq-full', 'dropbear', 'firewall4', 'haproxy', 'mwan3', 'netifyd', 'openvpn', 'snort3', 'strongswan',
    ];

    /**
     * Fills the last three months with the releases of a sample repository, one for each way they can end, for development only.
     */
    public function run(): void
    {
        $snapshots = Snapshot::where('repository', self::REPOSITORY)->pluck('id');
        ReleaseChange::whereIn('snapshot_id', $snapshots)->delete();
        Release::where('repository', self::REPOSITORY)->delete();
        Snapshot::whereKey($snapshots)->delete();

        foreach (range(84, 14, -7) as $week => $daysAgo) {
            match ($week % 4) {
                0 => $this->completeRelease($daysAgo),
                1 => $this->rolledBackRelease($daysAgo),
                2 => $this->overriddenRelease($daysAgo),
                3 => $this->replacedRelease($daysAgo),
            };
        }
        $this->currentReleases();
    }

    private function completeRelease(int $daysAgo): void
    {
        $snapshot = $this->pull($daysAgo);
        $this->release([
            [$snapshot, ReleaseState::WAITING, 0, $this->at($daysAgo)],
            [$snapshot, ReleaseState::ROLLING, 5, $this->at($daysAgo - 1, 2)],
            [$snapshot, ReleaseState::ROLLING, 25, $this->at($daysAgo - 2, 2)],
            [$snapshot, ReleaseState::COMPLETE, 100, $this->at($daysAgo - 3, 2)],
        ]);
    }

    private function rolledBackRelease(int $daysAgo): void
    {
        $snapshot = $this->pull($daysAgo);
        $this->release([
            [$snapshot, ReleaseState::WAITING, 0, $this->at($daysAgo)],
            [$snapshot, ReleaseState::ROLLING, 5, $this->at($daysAgo - 1, 2)],
            [$snapshot, ReleaseState::ROLLING, 25, $this->at($daysAgo - 2, 2)],
            [$snapshot, ReleaseState::ROLLED_BACK, 25, $this->at($daysAgo - 2, 10)],
        ]);
    }

    private function overriddenRelease(int $daysAgo): void
    {
        $snapshot = $this->pull($daysAgo);
        $fix = $this->pull($daysAgo - 2);
        $this->release([
            [$snapshot, ReleaseState::WAITING, 0, $this->at($daysAgo)],
            [$snapshot, ReleaseState::ROLLING, 5, $this->at($daysAgo - 1, 2)],
            [$fix, ReleaseState::ROLLING, 5, $this->at($daysAgo - 2, 10)],
            [$fix, ReleaseState::ROLLING, 25, $this->at($daysAgo - 3, 2)],
            [$fix, ReleaseState::COMPLETE, 100, $this->at($daysAgo - 4, 2)],
        ]);
    }

    private function replacedRelease(int $daysAgo): void
    {
        $snapshot = $this->pull($daysAgo);
        $newer = $this->pull($daysAgo - 1);
        $this->release([
            [$snapshot, ReleaseState::WAITING, 0, $this->at($daysAgo)],
            [$newer, ReleaseState::WAITING, 0, $this->at($daysAgo - 1)],
            [$newer, ReleaseState::ROLLING, 25, $this->at($daysAgo - 2, 2)],
            [$newer, ReleaseState::COMPLETE, 100, $this->at($daysAgo - 3, 2)],
        ]);
    }

    /**
     * A rolling release that was held for a day, with a newer one waiting.
     */
    private function currentReleases(): void
    {
        $rolling = $this->pull(6);
        $this->release([
            [$rolling, ReleaseState::WAITING, 0, $this->at(6)],
            [$rolling, ReleaseState::ROLLING, 5, $this->at(5, 2)],
            [$rolling, ReleaseState::HELD, 5, $this->at(5, 10)],
            [$rolling, ReleaseState::ROLLING, 5, $this->at(4, 10)],
            [$rolling, ReleaseState::ROLLING, 25, $this->at(3, 2)],
        ]);

        $waiting = $this->pull(2);
        $this->release([
            [$waiting, ReleaseState::WAITING, 0, $this->at(2)],
        ]);
    }

    private function at(int $daysAgo, int $hour = 0): Carbon
    {
        return today()->subDays($daysAgo)->setTime($hour, 0);
    }

    /**
     * Creates the release as its last change left it, with all its changes.
     *
     * @param  array<int, array{Snapshot, ReleaseState, int, Carbon}>  $changes
     */
    private function release(array $changes): void
    {
        [$snapshot, $state, $percentage, $changedAt] = end($changes);
        $release = Release::forceCreate([
            'repository' => self::REPOSITORY,
            'snapshot_id' => $snapshot->id,
            'state' => $state,
            'percentage' => $percentage,
            'created_at' => $changes[0][3],
            'updated_at' => $changedAt,
        ]);

        foreach ($changes as [$snapshot, $state, $percentage, $changedAt]) {
            ReleaseChange::forceCreate([
                'release_id' => $release->id,
                'snapshot_id' => $snapshot->id,
                'state' => $state,
                'percentage' => $percentage,
                'created_at' => $changedAt,
            ]);
        }
    }

    private function pull(int $daysAgo): Snapshot
    {
        $pulledAt = $this->at($daysAgo);

        return Snapshot::create([
            'repository' => self::REPOSITORY,
            'started_at' => $pulledAt,
            'path' => self::REPOSITORY.'/'.$pulledAt->format('YmdHis'),
            'state' => SnapshotState::READY,
            'manifest' => $this->manifest(Snapshot::where('repository', self::REPOSITORY)->count()),
        ]);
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
