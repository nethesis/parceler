<?php

//
// Copyright (C) 2026 Nethesis S.r.l.
// SPDX-License-Identifier: AGPL-3.0-or-later
//

namespace App\Http\Controllers;

use App\Actions\CompareSnapshotAction;
use App\FileChange;
use App\Jobs\PullRepository;
use App\Models\Snapshot;
use App\SnapshotState;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class SnapshotController extends Controller
{
    /**
     * Lists all the snapshots, newest first, including the ones whose files have been deleted.
     */
    public function index(Request $request): Response
    {
        $validated = $request->validate([
            'per_page' => ['integer', Rule::in([5, 10, 25, 50, 100])],
        ]);

        $snapshots = Snapshot::query()
            ->select(['id', 'repository', 'started_at', 'state'])
            ->latest('started_at')
            ->paginate((int) ($validated['per_page'] ?? 10));

        return Inertia::render('Snapshots', [
            'snapshots' => [
                'data' => $snapshots->map(fn (Snapshot $snapshot): array => [
                    'id' => $snapshot->id,
                    'repository' => $snapshot->repository,
                    'pulled_at' => $snapshot->started_at->toISOString(),
                    'state' => $snapshot->state,
                ]),
                'total' => $snapshots->total(),
                'current_page' => $snapshots->currentPage(),
                'per_page' => $snapshots->perPage(),
            ],
        ]);
    }

    /**
     * Requests a pull of every configured repository, same as the nightly one.
     */
    public function pull(): RedirectResponse
    {
        foreach (array_keys(config('repositories.repositories')) as $repository) {
            PullRepository::dispatch($repository);
        }
        Inertia::flash('toast', [
            'kind' => 'success',
            'title' => 'snapshots.pull_requested',
            'description' => 'snapshots.pull_requested_description',
        ]);

        return back();
    }

    /**
     * Lists the files of a snapshot, with what changed from the previous one of its repository.
     */
    public function show(Request $request, Snapshot $snapshot, CompareSnapshotAction $compareSnapshot): Response
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'versions' => ['array'],
            'versions.*' => ['string'],
            'changes' => ['array'],
            'changes.*' => [Rule::enum(FileChange::class)],
            'per_page' => ['integer', Rule::in([5, 10, 25, 50, 100])],
        ]);
        $search = $validated['search'] ?? '';
        $versions = $validated['versions'] ?? [];
        $changes = $validated['changes'] ?? [];
        $perPage = (int) ($validated['per_page'] ?? 10);
        $page = LengthAwarePaginator::resolveCurrentPage();

        $previous = Snapshot::query()
            ->where('repository', $snapshot->repository)
            ->where('id', '<', $snapshot->id)
            ->where('state', '!=', SnapshotState::PULLING)
            ->latest('id')
            ->first();

        $allFiles = $compareSnapshot->handle($snapshot, $previous);
        $files = $allFiles
            ->when($search !== '', fn ($files) => $files->filter(fn (array $file): bool => Str::contains($file['path'], $search, ignoreCase: true)))
            ->when($versions, fn ($files) => $files->filter(fn (array $file): bool => in_array(Str::before($file['path'], '/'), $versions)))
            ->when($changes, fn ($files) => $files->filter(fn (array $file): bool => in_array($file['change']->value, $changes)));

        return Inertia::render('Snapshot', [
            'snapshot' => [
                'id' => $snapshot->id,
                'repository' => $snapshot->repository,
                'pulled_at' => $snapshot->started_at->toISOString(),
                'state' => $snapshot->state,
            ],
            'previousPulledAt' => $previous?->started_at->toISOString(),
            'files' => [
                'data' => $files->forPage($page, $perPage)->values(),
                'total' => $files->count(),
                'current_page' => $page,
                'per_page' => $perPage,
            ],
            // the files at the root of the repository have no version
            'versions' => $allFiles->pluck('path')
                ->filter(fn (string $path): bool => str_contains($path, '/'))
                ->map(fn (string $path): string => Str::before($path, '/'))
                ->unique()
                ->sort(fn (string $a, string $b): int => version_compare($b, $a))
                ->values(),
            'filters' => ['search' => $search, 'versions' => $versions, 'changes' => $changes],
        ]);
    }
}
