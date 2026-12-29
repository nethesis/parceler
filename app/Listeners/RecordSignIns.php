<?php

//
// Copyright (C) 2026 Nethesis S.r.l.
// SPDX-License-Identifier: AGPL-3.0-or-later
//

namespace App\Listeners;

use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;

class RecordSignIns
{
    public function handleLogin(Login $event): void
    {
        activity()->causedBy($event->user)->event('signed_in')->log('signed_in');
    }

    public function handleFailed(Failed $event): void
    {
        activity()->withProperties(['email' => $event->credentials['email']])->event('sign_in_failed')->log('sign_in_failed');
    }

    public function handleLogout(Logout $event): void
    {
        activity()->causedBy($event->user)->event('signed_out')->log('signed_out');
    }
}
