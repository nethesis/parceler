<?php

//
// Copyright (C) 2026 Nethesis S.r.l.
// SPDX-License-Identifier: AGPL-3.0-or-later
//

namespace App\Models;

use App\PastReleaseStatus;
use App\ReleaseState;
use App\SnapshotState;
use Database\Factories\SnapshotFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A local mirror of an upstream repository directory.
 *
 * @property array<string, array{size: int|null, etag: string|null}> $manifest
 */
class Snapshot extends Model
{
    /** @use HasFactory<SnapshotFactory> */
    use HasFactory;

    protected $fillable = [
        'repository',
        'started_at',
        'path',
        'state',
        'manifest',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'state' => SnapshotState::class,
            'manifest' => 'array',
        ];
    }

    /**
     * @return HasMany<Release, $this>
     */
    public function releases(): HasMany
    {
        return $this->hasMany(Release::class);
    }

    /**
     * @return HasMany<ReleaseChange, $this>
     */
    public function releaseChanges(): HasMany
    {
        return $this->hasMany(ReleaseChange::class);
    }

    /**
     * The snapshots no longer in use as the complete, rolling or waiting release of their repository.
     */
    #[Scope]
    protected function past(Builder $query): void
    {
        $lastComplete = Release::query()->selectRaw('max(id)')->where('state', ReleaseState::COMPLETE)->groupBy('repository');

        $query->where('state', '!=', SnapshotState::PULLING)
            ->whereDoesntHave('releases', fn (Builder $query) => $query
                ->whereIn('state', [ReleaseState::WAITING, ReleaseState::ROLLING, ReleaseState::HELD])
                ->orWhereIn('id', $lastComplete));
    }

    /**
     * The past snapshots that ended with one of the statuses.
     *
     * @param  array<int, PastReleaseStatus>  $statuses
     */
    #[Scope]
    protected function endedAs(Builder $query, array $statuses): void
    {
        $query->where(function (Builder $query) use ($statuses): void {
            foreach ($statuses as $status) {
                $query->orWhere(fn (Builder $query) => match ($status) {
                    PastReleaseStatus::COMPLETE => $query->whereHas('releases', fn (Builder $query) => $query->where('state', ReleaseState::COMPLETE)),
                    PastReleaseStatus::ROLLED_BACK => $query->whereHas('releases', fn (Builder $query) => $query->where('state', ReleaseState::ROLLED_BACK)),
                    PastReleaseStatus::OVERRIDDEN => $query->whereDoesntHave('releases')
                        ->whereHas('releaseChanges', fn (Builder $query) => $query->where('state', '!=', ReleaseState::WAITING)),
                    PastReleaseStatus::REPLACED => $query->whereDoesntHave('releases')
                        ->whereDoesntHave('releaseChanges', fn (Builder $query) => $query->where('state', '!=', ReleaseState::WAITING)),
                });
            }
        });
    }

    /**
     * Adds replaced_at, when another snapshot took the place of this one on its release.
     */
    #[Scope]
    protected function withReplacedAt(Builder $query): void
    {
        $query->addSelect(['replaced_at' => ReleaseChange::query()
            ->select('release_changes.created_at')
            ->join('release_changes as own', 'own.release_id', '=', 'release_changes.release_id')
            ->whereColumn('own.snapshot_id', 'snapshots.id')
            ->whereColumn('release_changes.snapshot_id', '!=', 'own.snapshot_id')
            ->whereColumn('release_changes.id', '>', 'own.id')
            ->oldest('release_changes.id')
            ->limit(1),
        ])->withCasts(['replaced_at' => 'datetime']);
    }

    /**
     * The snapshots of the repository no download can get: older than the last complete one, or left without a release.
     */
    #[Scope]
    protected function unreachable(Builder $query, string $repository): void
    {
        $complete = Release::query()->complete($repository)->first();
        // the newest gets its release right after being pulled, and the next pull compares against it
        $newest = self::where('repository', $repository)->where('state', SnapshotState::READY)->max('id');

        $query->where('repository', $repository)
            ->where('id', '!=', $newest)
            ->where(fn (Builder $query) => $query
                ->where('id', '<', $complete?->snapshot_id ?? 0)
                ->orWhereDoesntHave('releases'));
    }
}
