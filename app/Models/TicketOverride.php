<?php

//
// Copyright (C) 2026 Nethesis S.r.l.
// SPDX-License-Identifier: AGPL-3.0-or-later
//

namespace App\Models;

use App\Observers\TicketOverrideObserver;
use Database\Factories\TicketOverrideFactory;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * A fixed rollout ticket for a machine, used on every release instead of the hashed one.
 */
#[ObservedBy([TicketOverrideObserver::class])]
class TicketOverride extends Model
{
    /** @use HasFactory<TicketOverrideFactory> */
    use HasFactory;

    protected $fillable = [
        'system_id',
        'ticket',
    ];

    /**
     * Every override, keyed by system id.
     *
     * @return array<string, int>
     */
    public static function tickets(): array
    {
        return Cache::get('ticket-overrides') ?? self::cacheTickets();
    }

    /**
     * Stores and returns every override, keyed by system id.
     *
     * @return array<string, int>
     */
    public static function cacheTickets(): array
    {
        $tickets = self::pluck('ticket', 'system_id')->all();
        Cache::forever('ticket-overrides', $tickets);

        return $tickets;
    }
}
