<?php

//
// Copyright (C) 2026 Nethesis S.r.l.
// SPDX-License-Identifier: AGPL-3.0-or-later
//

namespace App\Actions;

use App\Models\User;
use Illuminate\Support\Str;

class CreateUserAction
{
    /**
     * Creates a user who can't sign in until a password is set, bringing back the deleted one with the same email.
     */
    public function handle(string $name, string $email): User
    {
        $user = User::onlyTrashed()->where('email', $email)->first() ?? new User(['email' => $email]);
        $user->name = $name;
        $user->password = Str::random(40);
        $user->setRememberToken(Str::random(60));
        $user->deleted_at = null;
        $user->save();

        return $user;
    }
}
