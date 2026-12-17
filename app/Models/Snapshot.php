<?php

//
// Copyright (C) 2026 Nethesis S.r.l.
// SPDX-License-Identifier: AGPL-3.0-or-later
//

namespace App\Models;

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
