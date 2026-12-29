<?php

//
// Copyright (C) 2026 Nethesis S.r.l.
// SPDX-License-Identifier: AGPL-3.0-or-later
//

namespace App\Http\Controllers;

use App\AuditLogType;
use App\Models\ReleaseChange;
use App\Models\TicketOverride;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Activitylog\Models\Activity;

class AuditLogController extends Controller
{
    /**
     * Lists the recorded changes and sign-ins, newest first. A page past the last one redirects to the last one.
     */
    public function index(Request $request): Response|RedirectResponse
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'types' => ['array'],
            'types.*' => [Rule::enum(AuditLogType::class)],
            'users' => ['array'],
            'users.*' => ['regex:/^(automatic|\d+)$/'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
            // browsers can still use the old names, such as Asia/Calcutta
            'timezone' => ['nullable', 'timezone:all_with_bc'],
            'per_page' => ['integer', Rule::in([5, 10, 25, 50, 100])],
        ]);
        $search = $validated['search'] ?? null;
        $types = $validated['types'] ?? [];
        $userFilter = $validated['users'] ?? [];
        $from = $validated['from'] ?? null;
        $to = $validated['to'] ?? null;
        $timezone = $validated['timezone'] ?? config('app.timezone');

        $activities = Activity::query()
            ->when(! is_null($search), fn (Builder $query) => $query->where(function (Builder $query) use ($search): void {
                $foundUserIds = User::withTrashed()->whereLike('name', "%$search%")->orWhereLike('email', "%$search%")->pluck('id');
                $query->whereIn('causer_id', $foundUserIds)
                    ->orWhere(fn (Builder $query) => $query->where('subject_type', User::class)->whereIn('subject_id', $foundUserIds))
                    ->orWhereLike('properties->email', "%$search%");
                foreach (['system_id', 'fqdn', 'organization', 'description', 'name', 'email'] as $field) {
                    $query->orWhereLike("attribute_changes->attributes->$field", "%$search%")
                        ->orWhereLike("attribute_changes->old->$field", "%$search%");
                }
            }))
            ->when($types, fn (Builder $query) => $query->where(function (Builder $query) use ($types): void {
                foreach ($types as $type) {
                    $query->orWhere('subject_type', AuditLogType::from($type)->subjectType());
                }
            }))
            ->when($userFilter, fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->whereIn('causer_id', array_diff($userFilter, ['automatic']))
                ->when(in_array('automatic', $userFilter), fn (Builder $query) => $query->orWhere(fn (Builder $query) => $query
                    ->whereNull('causer_id')
                    ->where('event', '!=', 'sign_in_failed')))))
            ->when($from, fn (Builder $query) => $query->where('created_at', '>=', Carbon::parse($from, $timezone)->setTimezone(config('app.timezone'))))
            ->when($to, fn (Builder $query) => $query->where('created_at', '<', Carbon::parse($to, $timezone)->addDay()->setTimezone(config('app.timezone'))))
            ->latest('id')
            ->paginate((int) ($validated['per_page'] ?? 10));

        if ($activities->currentPage() > $activities->lastPage()) {
            return redirect($request->fullUrlWithQuery(['page' => $activities->lastPage()]));
        }

        $users = User::withTrashed()->orderBy('name')->orderBy('id')->get(['id', 'name']);
        $userNames = $users->pluck('name', 'id');

        return Inertia::render('AuditLog', [
            'events' => [
                'data' => $activities->map(fn (Activity $activity): array => $this->auditEvent($activity, $userNames)),
                'total' => $activities->total(),
                'current_page' => $activities->currentPage(),
                'per_page' => $activities->perPage(),
            ],
            'users' => $users->map(fn (User $user): array => ['id' => (string) $user->id, 'name' => $user->name]),
            'filters' => [
                'search' => $search ?? '',
                'types' => array_values($types),
                'users' => array_values($userFilter),
                'from' => $from,
                'to' => $to,
            ],
        ]);
    }

    /**
     * @param  Collection<int, string>  $userNames
     * @return array{id: int, date: string, user: string|null, event: string, subject: string|null, changes: array<int, array{field: string, old?: string|int|null, new?: string|int|null}>}
     */
    private function auditEvent(Activity $activity, Collection $userNames): array
    {
        $new = $activity->attribute_changes['attributes'] ?? null;
        $old = $activity->attribute_changes['old'] ?? null;

        return [
            'id' => $activity->id,
            'date' => $activity->created_at->toISOString(),
            'user' => $userNames->get($activity->causer_id),
            'event' => match ($activity->subject_type) {
                ReleaseChange::class => 'release_changed',
                TicketOverride::class => "ticket_$activity->event",
                User::class => "user_$activity->event",
                default => $activity->event,
            },
            'subject' => match ($activity->subject_type) {
                TicketOverride::class => $new['system_id'] ?? $old['system_id'],
                User::class => $userNames->get($activity->subject_id),
                default => $activity->properties['email'] ?? null,
            },
            'changes' => collect([...$old ?? [], ...$new ?? []])
                ->except(['release_id', 'snapshot_id', 'system_id'])
                ->keys()
                ->filter(fn (string $field): bool => ($old[$field] ?? null) !== ($new[$field] ?? null))
                ->map(fn (string $field): array => [
                    'field' => $field,
                    ...is_null($old) ? [] : ['old' => $old[$field] ?? null],
                    ...is_null($new) ? [] : ['new' => $new[$field] ?? null],
                ])
                ->values()
                ->all(),
        ];
    }
}
