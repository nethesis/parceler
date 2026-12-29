<?php

//
// Copyright (C) 2026 Nethesis S.r.l.
// SPDX-License-Identifier: AGPL-3.0-or-later
//

namespace App\Http\Controllers;

use App\Actions\LookUpSystemAction;
use App\Models\Release;
use App\Models\TicketOverride;
use App\ReleaseState;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class TicketOverrideController extends Controller
{
    /**
     * Lists the machines with a fixed ticket, newest first, with the percentage of the rollout in progress.
     * A page past the last one redirects to the last one.
     */
    public function index(Request $request): Response|RedirectResponse
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'organizations' => ['array'],
            'organizations.*' => ['string', 'max:255'],
            'system' => ['nullable', 'string', 'max:255'],
            'per_page' => ['integer', Rule::in([5, 10, 25, 50, 100])],
        ]);
        $search = $validated['search'] ?? null;
        $organizations = $validated['organizations'] ?? [];

        $tickets = TicketOverride::query()
            ->select(['id', 'system_id', 'fqdn', 'organization', 'ticket', 'description'])
            ->when(! is_null($search), fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->whereLike('system_id', "%$search%")
                ->orWhereLike('fqdn', "%$search%")
                ->orWhereLike('organization', "%$search%")
                ->orWhereLike('description', "%$search%")))
            ->when($organizations, fn (Builder $query) => $query->whereIn('organization', $organizations))
            ->latest('id')
            ->paginate((int) ($validated['per_page'] ?? 10));

        if ($tickets->currentPage() > $tickets->lastPage()) {
            return redirect($request->fullUrlWithQuery(['page' => $tickets->lastPage()]));
        }

        return Inertia::render('Tickets', [
            'tickets' => [
                'data' => $tickets->items(),
                'total' => $tickets->total(),
                'current_page' => $tickets->currentPage(),
                'per_page' => $tickets->perPage(),
            ],
            'organizations' => TicketOverride::query()
                ->whereNotNull('organization')
                ->distinct()
                ->pluck('organization')
                ->sort(SORT_NATURAL | SORT_FLAG_CASE)
                ->values(),
            'filters' => ['search' => $search ?? '', 'organizations' => array_values($organizations)],
            'system' => $validated['system'] ?? null,
            'rolloutPercentage' => Release::query()
                ->whereIn('state', [ReleaseState::ROLLING, ReleaseState::HELD])
                ->latest('snapshot_id')
                ->value('percentage'),
        ]);
    }

    public function lookup(Request $request, LookUpSystemAction $lookUpSystem): JsonResponse
    {
        $validated = $request->validate(['system' => ['required', 'string', 'max:255']]);

        return response()->json($lookUpSystem->handle($validated['system']));
    }

    public function store(Request $request): RedirectResponse
    {
        $ticketOverride = TicketOverride::create($request->validate([
            'system_id' => ['required', 'string', 'max:255', Rule::unique(TicketOverride::class)],
            'ticket' => ['required', 'integer', 'between:0,99'],
            'description' => ['nullable', 'string', 'max:255'],
        ], [
            'system_id.unique' => 'This system key already has a ticket',
        ]));
        Inertia::flash('toast', [
            'kind' => 'success',
            'title' => 'tickets.ticket_created',
            'description' => 'tickets.ticket_created_description',
            'params' => ['systemKey' => $ticketOverride->system_id],
        ]);

        return to_route('tickets.index');
    }

    public function update(Request $request, TicketOverride $ticketOverride): RedirectResponse
    {
        $ticketOverride->update($request->validate([
            'ticket' => ['required', 'integer', 'between:0,99'],
            'description' => ['nullable', 'string', 'max:255'],
        ]));
        Inertia::flash('toast', [
            'kind' => 'success',
            'title' => 'tickets.ticket_updated',
            'description' => 'tickets.ticket_updated_description',
            'params' => ['systemKey' => $ticketOverride->system_id],
        ]);

        return back();
    }

    public function destroy(TicketOverride $ticketOverride): RedirectResponse
    {
        $ticketOverride->delete();
        Inertia::flash('toast', [
            'kind' => 'success',
            'title' => 'tickets.ticket_deleted',
            'description' => 'tickets.ticket_deleted_description',
            'params' => ['systemKey' => $ticketOverride->system_id],
        ]);

        return back();
    }
}
