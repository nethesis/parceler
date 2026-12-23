<?php

//
// Copyright (C) 2026 Nethesis S.r.l.
// SPDX-License-Identifier: AGPL-3.0-or-later
//

namespace App\Http\Controllers;

use App\Actions\GetNextStepAction;
use App\Http\Resources\RolloutResource;
use App\Models\Release;
use App\ReleaseState;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Shows the rollout in progress, or the last one when nothing is rolling out, and what comes after it.
     */
    public function index(GetNextStepAction $getNextStep): Response
    {
        $rollout = Release::query()
            ->with('snapshot')
            ->where('state', '!=', ReleaseState::WAITING)
            ->latest('snapshot_id')
            ->first();
        $waiting = $rollout ? Release::query()->with('snapshot')->waiting($rollout->repository)->first() : null;
        $nextStep = match ($rollout?->state) {
            ReleaseState::ROLLING => $getNextStep->handle($rollout),
            ReleaseState::HELD => null,
            default => $waiting ? $getNextStep->handle($waiting) : null,
        };

        return Inertia::render('Dashboard', [
            'rollout' => $rollout ? RolloutResource::make($rollout)->resolve() : null,
            'nextStep' => $nextStep ? [
                'percentage' => $nextStep['percentage'],
                'at' => $nextStep['at']->format('Y-m-d\TH:i:s'),
            ] : null,
            'waiting' => $waiting ? [
                'pulled_at' => $waiting->snapshot->started_at->format('Y-m-d\TH:i:s'),
            ] : null,
        ]);
    }
}
