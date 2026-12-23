<?php

//
// Copyright (C) 2026 Nethesis S.r.l.
// SPDX-License-Identifier: AGPL-3.0-or-later
//

namespace App\Actions;

use App\Models\Release;
use Illuminate\Support\Carbon;

class GetNextStepAction
{
    /**
     * What release:step does to the release on the next rollout night, null when its repository has none.
     *
     * @return array{percentage: int, at: Carbon}|null
     */
    public function handle(Release $release): ?array
    {
        $rollout = config("repositories.repositories.$release->repository.rollout");
        // 02:00 is when routes/console.php schedules release:step, keep them in sync
        $at = collect(range(0, 7))
            ->map(fn (int $days): Carbon => today()->addDays($days)->setTime(2, 0))
            ->first(fn (Carbon $night): bool => $night->isFuture() && in_array(strtolower($night->format('D')), $rollout['nights'] ?? []));
        if (is_null($at)) {
            return null;
        }

        return [
            'percentage' => collect($rollout['steps'])->first(fn (int $step): bool => $step > $release->percentage, 100),
            'at' => $at,
        ];
    }
}
