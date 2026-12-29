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
 * A snapshot rolling out to the machines whose ticket is not above the percentage, the others get the last complete release.
 */
#[ObservedBy([ReleaseObserver::class])]
class Release extends Model
{
    /** @use HasFactory<ReleaseFactory> */
    use HasFactory;

    protected $fillable = [
        'repository',
        'snapshot_id',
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
     * The release of the repository rolling out, held or not.
     */
    #[Scope]
    protected function rolling(Builder $query, string $repository): void
    {
        $query->where('repository', $repository)
            ->whereIn('state', [ReleaseState::ROLLING, ReleaseState::HELD]);
    }

    /**
     * The release of the repository waiting for the rolling one to complete.
     */
    #[Scope]
    protected function waiting(Builder $query, string $repository): void
    {
        $query->where('repository', $repository)
            ->where('state', ReleaseState::WAITING);
    }

    /**
     * The complete releases of the repository, newest first.
     */
    #[Scope]
    protected function complete(Builder $query, string $repository): void
    {
        $query->where('repository', $repository)
            ->where('state', ReleaseState::COMPLETE)
            ->latest('id');
    }

    /**
     * The rollout in progress first, or the last one when nothing is rolling out.
     */
    #[Scope]
    protected function latestRollout(Builder $query): void
    {
        $query->where('state', '!=', ReleaseState::WAITING)
            ->latest('snapshot_id');
    }

    /**
     * The first rollout step of the repository when waiting, then the first one above the percentage, 100 after the last one.
     */
    public function nextPercentage(): int
    {
        $steps = config("repositories.repositories.$this->repository.rollout.steps");
        if ($this->state === ReleaseState::WAITING) {
            return $steps[0];
        }

        return collect($steps)
            ->first(fn (int $step): bool => $step > $this->percentage, 100);
    }

    /**
     * Snapshot path served to the machine: the rolling release when its ticket is not above the percentage, the last complete one otherwise.
     */
    public static function pathFor(string $repository, string $systemId): ?string
    {
        $current = Cache::remember(self::cacheKey($repository), now()->addHour(), function () use ($repository): array {
            $rolling = self::query()->rolling($repository)->first();

            return [
                'rolling_id' => $rolling?->id,
                'rolling_path' => $rolling?->snapshot->path,
                'percentage' => $rolling?->percentage,
                'complete_path' => self::query()->complete($repository)->first()?->snapshot->path,
            ];
        });

        if (! is_null($current['rolling_id'])) {
            $ticket = TicketOverride::ticketFor($systemId) ?? self::pickTicket($current['rolling_id'], $systemId);
            if ($ticket <= $current['percentage']) {
                return $current['rolling_path'];
            }
        }

        return $current['complete_path'];
    }

    /**
     * Ticket from 1 to 100 of a machine without a fixed one, hashed with the release id so each release picks a different first group of machines.
     */
    public static function pickTicket(int $releaseId, string $systemId): int
    {
        return crc32("$systemId-$releaseId") % 100 + 1;
    }

    public static function cacheKey(string $repository): string
    {
        return "release-$repository";
    }
}
