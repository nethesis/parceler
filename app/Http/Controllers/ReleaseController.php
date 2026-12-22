<?php

//
// Copyright (C) 2026 Nethesis S.r.l.
// SPDX-License-Identifier: AGPL-3.0-or-later
//

namespace App\Http\Controllers;

use App\Http\Requests\ListReleasesRequest;
use App\Models\Snapshot;
use App\PastReleaseStatus;
use App\ReleaseState;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class ReleaseController extends Controller
{
    /**
     * Lists the past releases, newest first.
     */
    public function index(ListReleasesRequest $request): Response
    {
        $statuses = $request->validated('statuses', []);
        $from = $request->validated('from');
        $to = $request->validated('to');

        $releases = Snapshot::query()
            ->select(['id', 'started_at'])
            ->past()
            ->withReplacedAt()
            ->withMax('releaseChanges', 'percentage')
            ->with('releases')
            ->when($statuses, fn (Builder $query) => $query->endedAs(array_map(PastReleaseStatus::from(...), $statuses)))
            ->when($from, fn (Builder $query) => $query->where('started_at', '>=', Carbon::parse($from)))
            ->when($to, fn (Builder $query) => $query->where('started_at', '<', Carbon::parse($to)->addDay()))
            ->latest('started_at')
            ->paginate((int) $request->validated('per_page', 10));

        return Inertia::render('Releases', [
            'releases' => [
                'data' => $releases->map($this->pastRelease(...)),
                'total' => $releases->total(),
                'current_page' => $releases->currentPage(),
                'per_page' => $releases->perPage(),
            ],
            'filters' => ['statuses' => $statuses, 'from' => $from, 'to' => $to],
        ]);
    }

    /**
     * Dates have no offset, so the browser shows them in the timezone of the rollout schedule.
     *
     * @return array{id: int, pulled_at: string, status: PastReleaseStatus, percentage: int|null, ended_at: string|null}
     */
    private function pastRelease(Snapshot $snapshot): array
    {
        $release = $snapshot->releases->first();
        $percentage = $release?->percentage ?? $snapshot->release_changes_max_percentage;
        $endedAt = $release?->updated_at ?? $snapshot->replaced_at;

        $status = match (true) {
            $release?->state === ReleaseState::COMPLETE => PastReleaseStatus::COMPLETE,
            $release?->state === ReleaseState::ROLLED_BACK => PastReleaseStatus::ROLLED_BACK,
            $percentage > 0 => PastReleaseStatus::OVERRIDDEN,
            default => PastReleaseStatus::REPLACED,
        };

        return [
            'id' => $snapshot->id,
            'pulled_at' => $snapshot->started_at->format('Y-m-d\TH:i:s'),
            'status' => $status,
            'percentage' => $status === PastReleaseStatus::REPLACED ? null : $percentage,
            'ended_at' => $endedAt?->format('Y-m-d\TH:i:s'),
        ];
    }
}
