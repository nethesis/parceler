<?php

//
// Copyright (C) 2026 Nethesis S.r.l.
// SPDX-License-Identifier: AGPL-3.0-or-later
//

namespace App\Actions;

use App\Models\Release;
use App\Models\TicketOverride;

class LookUpSystemAction
{
    /**
     * What a machine gets now from the repository of the latest rollout, any system key gets an answer.
     * The ticket is null when nothing is rolling out and the machine has no fixed one.
     *
     * @return array{system_key: string, ticket: int|null, ticket_override: TicketOverride|null, release: 'rolling'|'complete'|null, snapshot: array{id: int, pulled_at: string}|null}
     */
    public function handle(string $systemKey): array
    {
        $repository = Release::query()->latestRollout()->value('repository') ?? '';
        $rolling = Release::query()->with('snapshot')->rolling($repository)->first();
        $complete = Release::query()->with('snapshot')->complete($repository)->first();
        $ticketOverride = TicketOverride::query()
            ->select(['id', 'system_id', 'fqdn', 'organization', 'ticket', 'description'])
            ->where('system_id', $systemKey)
            ->first();

        $ticket = $ticketOverride?->ticket ?? ($rolling ? Release::pickTicket($rolling->id, $systemKey) : null);
        $isReached = ! is_null($rolling) && $ticket <= $rolling->percentage;
        $release = $isReached ? $rolling : $complete;

        return [
            'system_key' => $systemKey,
            'ticket' => $ticket,
            'ticket_override' => $ticketOverride,
            'release' => match (true) {
                is_null($release) => null,
                $isReached => 'rolling',
                default => 'complete',
            },
            'snapshot' => $release ? [
                'id' => $release->snapshot->id,
                'pulled_at' => $release->snapshot->started_at->toISOString(),
            ] : null,
        ];
    }
}
