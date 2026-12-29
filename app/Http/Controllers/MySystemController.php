<?php

//
// Copyright (C) 2026 Nethesis S.r.l.
// SPDX-License-Identifier: AGPL-3.0-or-later
//

namespace App\Http\Controllers;

use App\Actions\CreateTicketsAction;
use App\Models\Release;
use App\Models\TicketOverride;
use App\ReleaseState;
use App\Services\MySystems;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class MySystemController extends Controller
{
    /**
     * Lists the systems on My with the fixed ticket they already have, null when My can't be reached.
     */
    public function index(Request $request, MySystems $mySystems): Response
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'organizations' => ['array'],
            'organizations.*.id' => ['required', 'string', 'max:255'],
            'organizations.*.name' => ['required', 'string', 'max:255'],
            'page' => ['integer', 'min:1'],
            'per_page' => ['integer', Rule::in([5, 10, 25, 50, 100])],
        ]);
        $search = $validated['search'] ?? null;
        $organizations = $validated['organizations'] ?? [];
        $page = (int) ($validated['page'] ?? 1);
        $perPage = (int) ($validated['per_page'] ?? 10);

        try {
            $systems = $mySystems->search($search, array_column($organizations, 'id'), $page, $perPage);
            $tickets = TicketOverride::query()
                ->whereIn('system_id', array_column($systems['data'], 'system_key'))
                ->pluck('ticket', 'system_id');
            $systems['data'] = Arr::map($systems['data'], fn (array $system): array => [
                ...$system,
                'ticket' => $tickets->get($system['system_key']),
            ]);
        } catch (ConnectionException|RequestException $e) {
            report($e);
            $systems = null;
        }

        return Inertia::render('MySystems', [
            'systems' => is_null($systems) ? null : [
                ...$systems,
                'current_page' => $page,
                'per_page' => $perPage,
            ],
            'filters' => ['search' => $search ?? '', 'organizations' => array_values($organizations)],
            'rolloutPercentage' => Release::query()
                ->whereIn('state', [ReleaseState::ROLLING, ReleaseState::HELD])
                ->latest('snapshot_id')
                ->value('percentage'),
        ]);
    }

    public function organizations(Request $request, MySystems $mySystems): JsonResponse
    {
        $validated = $request->validate(['search' => ['nullable', 'string', 'max:255']]);

        return response()->json($mySystems->organizations($validated['search'] ?? null));
    }

    public function store(Request $request, CreateTicketsAction $createTickets): RedirectResponse
    {
        $validated = $request->validate([
            'systems' => ['required', 'array', 'max:100'],
            'systems.*.system_key' => ['required', 'string', 'max:255', 'distinct', Rule::unique(TicketOverride::class, 'system_id')],
            'systems.*.fqdn' => ['present', 'nullable', 'string', 'max:255'],
            'systems.*.organization' => ['present', 'nullable', 'string', 'max:255'],
            'ticket' => ['required', 'integer', 'between:0,99'],
            'description' => ['nullable', 'string', 'max:255'],
        ], [
            'systems.max' => 'Select at most :max systems',
            'systems.*.system_key.unique' => 'System :input already has a ticket',
        ]);
        $createTickets->handle($validated['systems'], (int) $validated['ticket'], $validated['description'] ?? null);
        Inertia::flash('toast', [
            'kind' => 'success',
            'title' => 'tickets.tickets_created',
            'description' => 'tickets.tickets_created_description',
            'params' => ['count' => count($validated['systems'])],
        ]);

        return to_route('tickets.index');
    }
}
