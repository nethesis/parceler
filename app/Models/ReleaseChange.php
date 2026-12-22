<?php

//
// Copyright (C) 2026 Nethesis S.r.l.
// SPDX-License-Identifier: AGPL-3.0-or-later
//

namespace App\Models;

use App\ReleaseState;
use Database\Factories\ReleaseChangeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * What a release looked like after each of its changes.
 */
class ReleaseChange extends Model
{
    /** @use HasFactory<ReleaseChangeFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    protected $fillable = [
        'release_id',
        'snapshot_id',
        'state',
        'percentage',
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
}
