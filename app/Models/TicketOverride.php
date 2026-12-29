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
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * A fixed rollout ticket for a machine, used on every release instead of the hashed one.
 */
#[ObservedBy([TicketOverrideObserver::class])]
class TicketOverride extends Model
{
    /** @use HasFactory<TicketOverrideFactory> */
    use HasFactory, LogsActivity;

    protected $fillable = [
        'system_id',
        'fqdn',
        'organization',
        'ticket',
        'description',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->dontLogEmptyChanges();
    }

    /**
     * The fixed ticket of the machine, null when it has none.
     */
    public static function ticketFor(string $systemId): ?int
    {
        // wrapped in an array, the cache doesn't store a null
        return Cache::remember(self::cacheKey($systemId), now()->addHour(), fn (): array => [
            'ticket' => self::where('system_id', $systemId)->value('ticket'),
        ])['ticket'];
    }

    public static function cacheKey(string $systemId): string
    {
        return "ticket-override-$systemId";
    }
}
