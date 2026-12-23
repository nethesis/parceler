<?php

//
// Copyright (C) 2026 Nethesis S.r.l.
// SPDX-License-Identifier: AGPL-3.0-or-later
//

namespace App\Http\Resources;

use App\Models\Release;
use App\ReleaseState;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Release
 */
class RolloutResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array{pulled_at: string, status: ReleaseState, percentage: int}
     */
    public function toArray(Request $request): array
    {
        return [
            'pulled_at' => $this->snapshot->started_at->format('Y-m-d\TH:i:s'),
            'status' => $this->state,
            'percentage' => $this->percentage,
        ];
    }
}
