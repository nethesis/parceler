<?php

//
// Copyright (C) 2026 Nethesis S.r.l.
// SPDX-License-Identifier: AGPL-3.0-or-later
//

namespace App\Actions;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Password;

class CreatePasswordLinkAction
{
    /**
     * Creates the link a user sets the password with, the previous one stops working.
     *
     * @return array{name: string, url: string, expires_at: string}
     */
    public function handle(User $user): array
    {
        activity()->performedOn($user)->event('password_link_created')->log('password_link_created');

        return [
            'name' => $user->name,
            'url' => route('password.edit', ['token' => Password::createToken($user), 'email' => $user->email]),
            'expires_at' => Carbon::now()->addMinutes(config('auth.passwords.users.expire'))->toISOString(),
        ];
    }
}
