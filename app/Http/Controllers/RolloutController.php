<?php

//
// Copyright (C) 2026 Nethesis S.r.l.
// SPDX-License-Identifier: AGPL-3.0-or-later
//

namespace App\Http\Controllers;

use App\Actions\HoldReleaseAction;
use App\Actions\OverrideReleaseAction;
use App\Actions\PushReleaseAction;
use App\Actions\ResumeReleaseAction;
use App\Actions\RollbackReleaseAction;
use App\Exceptions\InvalidPercentageException;
use App\Exceptions\ReleaseNotFoundException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class RolloutController extends Controller
{
    public function hold(string $repository, HoldReleaseAction $holdRelease): RedirectResponse
    {
        try {
            $release = $holdRelease->handle($repository);
            Inertia::flash('toast', [
                'kind' => 'success',
                'title' => 'releases.release_held',
                'description' => 'releases.release_held_description',
                'params' => ['percentage' => $release->percentage],
            ]);
        } catch (ReleaseNotFoundException) {
            Inertia::flash('toast', [
                'kind' => 'error',
                'title' => 'releases.cannot_hold_release',
                'description' => 'releases.cannot_hold_release_description',
            ]);
        }

        return back();
    }

    public function resume(string $repository, ResumeReleaseAction $resumeRelease): RedirectResponse
    {
        try {
            $resumeRelease->handle($repository);
            Inertia::flash('toast', [
                'kind' => 'success',
                'title' => 'releases.release_resumed',
                'description' => 'releases.release_resumed_description',
            ]);
        } catch (ReleaseNotFoundException) {
            Inertia::flash('toast', [
                'kind' => 'error',
                'title' => 'releases.cannot_resume_release',
                'description' => 'releases.cannot_resume_release_description',
            ]);
        }

        return back();
    }

    public function push(Request $request, string $repository, PushReleaseAction $pushRelease): RedirectResponse
    {
        $percentage = (int) $request->validate([
            'percentage' => ['required', 'integer', 'between:1,100'],
        ])['percentage'];

        try {
            $pushRelease->handle($repository, $percentage);
            Inertia::flash('toast', [
                'kind' => 'success',
                'title' => 'releases.release_pushed',
                'description' => 'releases.release_pushed_description',
                'params' => ['percentage' => $percentage],
            ]);
        } catch (ReleaseNotFoundException|InvalidPercentageException) {
            Inertia::flash('toast', [
                'kind' => 'error',
                'title' => 'releases.cannot_push_release',
                'description' => 'releases.cannot_push_release_description',
                'params' => ['percentage' => $percentage],
            ]);
        }

        return back();
    }

    public function rollback(string $repository, RollbackReleaseAction $rollbackRelease): RedirectResponse
    {
        try {
            $rollbackRelease->handle($repository);
            Inertia::flash('toast', [
                'kind' => 'success',
                'title' => 'releases.release_rolled_back',
                'description' => 'releases.release_rolled_back_description',
            ]);
        } catch (ReleaseNotFoundException) {
            Inertia::flash('toast', [
                'kind' => 'error',
                'title' => 'releases.cannot_rollback_release',
                'description' => 'releases.cannot_rollback_release_description',
            ]);
        }

        return back();
    }

    public function override(string $repository, OverrideReleaseAction $overrideRelease): RedirectResponse
    {
        try {
            $release = $overrideRelease->handle($repository);
            Inertia::flash('toast', [
                'kind' => 'success',
                'title' => 'releases.release_overridden',
                'description' => 'releases.release_overridden_description',
                'params' => ['percentage' => $release->percentage],
            ]);
        } catch (ReleaseNotFoundException) {
            Inertia::flash('toast', [
                'kind' => 'error',
                'title' => 'releases.cannot_override_release',
                'description' => 'releases.cannot_override_release_description',
            ]);
        }

        return back();
    }
}
