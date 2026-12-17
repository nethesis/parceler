<?php

//
// Copyright (C) 2026 Nethesis S.r.l.
// SPDX-License-Identifier: AGPL-3.0-or-later
//

namespace App\Listeners;

use Illuminate\Foundation\Events\DiagnosingHealth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;

class CheckServicesHealth
{
    /**
     * Fails the health route when the database or Redis can't be reached.
     */
    public function handle(DiagnosingHealth $event): void
    {
        DB::select('select 1');
        Redis::ping();
    }
}
