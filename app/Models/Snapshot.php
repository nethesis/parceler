<?php

//
// Copyright (C) 2026 Nethesis S.r.l.
// SPDX-License-Identifier: AGPL-3.0-or-later
//

namespace App\Models;

use App\SnapshotState;
use Database\Factories\SnapshotFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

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
            'state' => SnapshotState::class,
            'manifest' => 'array',
        ];
    }

    /**
     * Path of the latest ready snapshot of the repository, null if none was pulled yet.
     */
    public static function currentPath(string $repository): ?string
    {
        return Cache::rememberForever(self::currentPathCacheKey($repository), fn (): ?string => self::where('repository', $repository)
            ->where('state', SnapshotState::READY)
            ->latest('id')
            ->value('path'));
    }

    /**
     * Marks the snapshot as ready, making it the one served for its repository.
     */
    public function markReady(): void
    {
        $this->update(['state' => SnapshotState::READY]);
        Cache::forever(self::currentPathCacheKey($this->repository), $this->path);
    }

    private static function currentPathCacheKey(string $repository): string
    {
        return "snapshot-current-path-$repository";
    }
}
