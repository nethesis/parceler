<?php

//
// Copyright (C) 2026 Nethesis S.r.l.
// SPDX-License-Identifier: AGPL-3.0-or-later
//

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Inertia\Inertia;
use Inertia\Response;

class AccountController extends Controller
{
    /**
     * Shows the account of the signed in user, whose name and email are shared with every page.
     */
    public function show(): Response
    {
        return Inertia::render('Account');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', 'confirmed', PasswordRule::defaults()],
        ]);
        $request->user()->update(['password' => $validated['password']]);
        // a pending password link could still replace the new password
        Password::deleteToken($request->user());
        activity()->performedOn($request->user())->event('password_changed')->log('password_changed');
        Inertia::flash('toast', [
            'kind' => 'success',
            'title' => 'account.password_changed',
            'description' => 'account.password_changed_description',
        ]);

        return back();
    }
}
