<?php

//
// Copyright (C) 2026 Nethesis S.r.l.
// SPDX-License-Identifier: AGPL-3.0-or-later
//

namespace App\Http\Controllers;

use App\Models\Release;
use App\ReleaseState;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Shows the rollout in progress, or the last one when nothing is rolling out, and what comes after it.
     */
    public function index(): Response
    {
        $rollout = Release::query()
            ->with('snapshot')
            ->where('state', '!=', ReleaseState::WAITING)
            ->latest('snapshot_id')
            ->first();
        $waiting = $rollout ? Release::query()->with('snapshot')->waiting($rollout->repository)->first() : null;

        return Inertia::render('Dashboard', [
            'rollout' => $rollout ? [
                'pulled_at' => $rollout->snapshot->started_at->format('Y-m-d\TH:i:s'),
                'status' => $rollout->state,
                'percentage' => $rollout->percentage,
            ] : null,
            'nextStep' => match ($rollout?->state) {
                ReleaseState::ROLLING => $this->nextStep($rollout),
                ReleaseState::HELD => null,
                default => $waiting ? $this->nextStep($waiting) : null,
            },
            'waiting' => $waiting ? [
                'pulled_at' => $waiting->snapshot->started_at->format('Y-m-d\TH:i:s'),
            ] : null,
        ]);
    }

    /**
     * What release:step does to the release on the next rollout night, null when its repository has none.
     *
     * @return array{percentage: int, at: string}|null
     */
    private function nextStep(Release $release): ?array
    {
        $rollout = config("repositories.repositories.$release->repository.rollout");
        // 02:00 is when routes/console.php schedules release:step, keep them in sync
        $at = collect(range(0, 7))
            ->map(fn (int $days): Carbon => today()->addDays($days)->setTime(2, 0))
            ->first(fn (Carbon $night): bool => $night->isFuture() && in_array(strtolower($night->format('D')), $rollout['nights'] ?? []));
        if (! $at) {
            return null;
        }

        return [
            'percentage' => collect($rollout['steps'])->first(fn (int $step): bool => $step > $release->percentage, 100),
            'at' => $at->format('Y-m-d\TH:i:s'),
        ];
    }
}
