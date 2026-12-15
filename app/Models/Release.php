<?php

//
// Copyright (C) 2026 Nethesis S.r.l.
// SPDX-License-Identifier: AGPL-3.0-or-later
//

namespace App\Models;

use App\Observers\ReleaseObserver;
use App\ReleaseState;
use Database\Factories\ReleaseFactory;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;

/**
 * A snapshot rolling out to the machines whose ticket is below the percentage, the others get the previous release.
 */
#[ObservedBy([ReleaseObserver::class])]
class Release extends Model
{
    /** @use HasFactory<ReleaseFactory> */
    use HasFactory;

    protected $fillable = [
        'repository',
        'snapshot_id',
        'previous_release_id',
        'percentage',
        'state',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'state' => ReleaseState::class,
        ];
    }

    /**
     * @return BelongsTo<Snapshot, $this>
     */
    public function snapshot(): BelongsTo
    {
        return $this->belongsTo(Snapshot::class);
    }

    /**
     * @return BelongsTo<Release, $this>
     */
    public function previousRelease(): BelongsTo
    {
        return $this->belongsTo(Release::class, 'previous_release_id');
    }

    /**
     * The releases of the repository that weren't rolled back, the one being served first.
     */
    #[Scope]
    protected function current(Builder $query, string $repository): void
    {
        $query->where('repository', $repository)
            ->where('state', '!=', ReleaseState::ROLLED_BACK)
            ->latest('id');
    }

    /**
     * Starts rolling out the snapshot, stopping the release still rolling out. The first release is complete at once.
     */
    public static function start(Snapshot $snapshot): Release
    {
        $current = self::query()->current($snapshot->repository)->first();
        if (is_null($current)) {
            return self::create([
                'repository' => $snapshot->repository,
                'snapshot_id' => $snapshot->id,
                'percentage' => 100,
                'state' => ReleaseState::COMPLETE,
            ]);
        }

        if (in_array($current->state, [ReleaseState::ROLLING, ReleaseState::HELD])) {
            $current->update(['state' => ReleaseState::STOPPED]);
        }

        return self::create([
            'repository' => $snapshot->repository,
            'snapshot_id' => $snapshot->id,
            'previous_release_id' => $current->id,
            'percentage' => 0,
            'state' => ReleaseState::ROLLING,
        ]);
    }

    /**
     * Snapshot path served to the machine: the newest release in the chain whose percentage is above its ticket.
     */
    public static function pathFor(string $repository, string $systemId): ?string
    {
        $override = TicketOverride::tickets()[$systemId] ?? null;
        $chain = Cache::get(self::chainCacheKey($repository)) ?? self::cacheChain($repository);

        foreach ($chain as $release) {
            $ticket = $override ?? crc32("$systemId-{$release['id']}") % 100;
            if ($release['complete'] || $ticket < $release['percentage']) {
                return $release['path'];
            }
        }

        return null;
    }

    /**
     * Stores and returns the current release followed by its previous ones, down to the last complete.
     *
     * @return list<array{id: int, complete: bool, percentage: int, path: string}>
     */
    public static function cacheChain(string $repository): array
    {
        $chain = [];
        $release = self::query()->current($repository)->first();
        while (! is_null($release)) {
            $complete = $release->state === ReleaseState::COMPLETE;
            $chain[] = [
                'id' => $release->id,
                'complete' => $complete,
                'percentage' => $release->percentage,
                'path' => $release->snapshot->path,
            ];
            $release = $complete ? null : $release->previousRelease;
        }
        Cache::forever(self::chainCacheKey($repository), $chain);

        return $chain;
    }

    private static function chainCacheKey(string $repository): string
    {
        return "release-chain-$repository";
    }
}
