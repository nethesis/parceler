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
use App\Http\Resources\RolloutResource;
use App\Models\Release;
use App\Models\ReleaseChange;
use App\Models\Snapshot;
use App\PastReleaseStatus;
use App\ReleaseState;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ReleaseController extends Controller
{
    /**
     * Lists the past releases, newest first, with the progress of the latest rollout.
     */
    public function index(Request $request): Response
    {
        $validated = $request->validate([
            'statuses' => ['array'],
            'statuses.*' => [Rule::enum(PastReleaseStatus::class)],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
            // browsers can still use the old names, such as Asia/Calcutta
            'timezone' => ['nullable', 'timezone:all_with_bc'],
            'per_page' => ['integer', Rule::in([5, 10, 25, 50, 100])],
        ]);
        $statuses = $validated['statuses'] ?? [];
        $from = $validated['from'] ?? null;
        $to = $validated['to'] ?? null;
        $timezone = $validated['timezone'] ?? config('app.timezone');

        $releases = Snapshot::query()
            ->select(['id', 'started_at'])
            ->past()
            ->withReplacedAt()
            ->withMax(['releaseChanges' => fn (Builder $query) => $query->where('state', '!=', ReleaseState::WAITING)], 'percentage')
            ->with('releases')
            ->when($statuses, fn (Builder $query) => $query->endedAs(array_map(PastReleaseStatus::from(...), $statuses)))
            ->when($from, fn (Builder $query) => $query->where('started_at', '>=', Carbon::parse($from, $timezone)->setTimezone(config('app.timezone'))))
            ->when($to, fn (Builder $query) => $query->where('started_at', '<', Carbon::parse($to, $timezone)->addDay()->setTimezone(config('app.timezone'))))
            ->latest('started_at')
            ->paginate((int) ($validated['per_page'] ?? 10));

        $rollout = Release::query()->with('snapshot')->latestRollout()->first();

        return Inertia::render('Releases', [
            'releases' => [
                'data' => $releases->map($this->pastRelease(...)),
                'total' => $releases->total(),
                'current_page' => $releases->currentPage(),
                'per_page' => $releases->perPage(),
            ],
            'filters' => ['statuses' => $statuses, 'from' => $from, 'to' => $to],
            'rollout' => $rollout ? $this->rolloutProgress($rollout) : null,
            'waiting' => $rollout ? $this->waitingRelease($rollout->repository) : null,
        ]);
    }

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

    /**
     * @return array{repository: string, pulled_at: string, status: ReleaseState, percentage: int, steps: Collection<int, array{percentage: int, reached_at: string|null}>}
     */
    private function rolloutProgress(Release $release): array
    {
        $changes = $release->snapshot->releaseChanges()->where('state', '!=', ReleaseState::WAITING)->oldest('id')->get();
        // a release can also be pushed to a percentage that isn't one of the configured steps
        $steps = collect(config("repositories.repositories.$release->repository.rollout.steps"))
            ->merge($changes->pluck('percentage'))
            ->push(100)
            ->unique()
            ->sort()
            ->values();

        return [
            'repository' => $release->repository,
            ...RolloutResource::make($release)->resolve(),
            'steps' => $steps->map(fn (int $step): array => [
                'percentage' => $step,
                'reached_at' => $changes->first(fn (ReleaseChange $change): bool => $change->percentage >= $step)?->created_at->toISOString(),
            ]),
        ];
    }

    /**
     * @return array{pulled_at: string, first_step: int}|null
     */
    private function waitingRelease(string $repository): ?array
    {
        $waiting = Release::query()->with('snapshot')->waiting($repository)->first();

        return $waiting ? [
            'pulled_at' => $waiting->snapshot->started_at->toISOString(),
            'first_step' => $waiting->nextPercentage(),
        ] : null;
    }

    /**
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
            ! is_null($percentage) => PastReleaseStatus::OVERRIDDEN,
            default => PastReleaseStatus::REPLACED,
        };

        return [
            'id' => $snapshot->id,
            'pulled_at' => $snapshot->started_at->toISOString(),
            'status' => $status,
            'percentage' => $status === PastReleaseStatus::REPLACED ? null : $percentage,
            'ended_at' => $endedAt?->toISOString(),
        ];
    }
}
