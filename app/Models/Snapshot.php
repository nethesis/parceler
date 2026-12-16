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
}
