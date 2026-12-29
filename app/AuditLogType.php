<?php

//
// Copyright (C) 2026 Nethesis S.r.l.
// SPDX-License-Identifier: AGPL-3.0-or-later
//

namespace App;

use App\Models\ReleaseChange;
use App\Models\TicketOverride;
use App\Models\User;

enum AuditLogType: string
{
    case RELEASES = 'releases';
    case TICKETS = 'tickets';
    case USERS = 'users';
    case SIGN_INS = 'sign_ins';

    /**
     * The model the records of this type are about, sign-ins are not about any.
     */
    public function subjectType(): ?string
    {
        return match ($this) {
            self::RELEASES => ReleaseChange::class,
            self::TICKETS => TicketOverride::class,
            self::USERS => User::class,
            self::SIGN_INS => null,
        };
    }
}
