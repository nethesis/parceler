<?php

//
// Copyright (C) 2026 Nethesis S.r.l.
// SPDX-License-Identifier: AGPL-3.0-or-later
//

namespace App\Http\Controllers;

use App\Actions\CreatePasswordLinkAction;
use App\Actions\CreateUserAction;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    /**
     * Lists the users by name. A page past the last one redirects to the last one.
     */
    public function index(Request $request): Response|RedirectResponse
    {
        $validated = $request->validate([
            'per_page' => ['integer', Rule::in([5, 10, 25, 50, 100])],
        ]);

        $users = User::query()
            ->select(['id', 'name', 'email'])
            ->orderBy('name')
            ->orderBy('id')
            ->paginate((int) ($validated['per_page'] ?? 10));

        if ($users->currentPage() > $users->lastPage()) {
            return redirect($request->fullUrlWithQuery(['page' => $users->lastPage()]));
        }

        return Inertia::render('Users', [
            'users' => [
                'data' => $users->map(fn (User $user): array => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'is_current' => $user->is($request->user()),
                ]),
                'total' => $users->total(),
                'current_page' => $users->currentPage(),
                'per_page' => $users->perPage(),
            ],
        ]);
    }

    public function store(Request $request, CreateUserAction $createUser, CreatePasswordLinkAction $createPasswordLink): RedirectResponse
    {
        // Fortify lowercases the email on sign in, so it must be stored that way
        $request->merge(['email' => $request->string('email')->lower()->toString()]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class)->withoutTrashed()],
        ], [
            'email.unique' => 'This email is already used by another user',
        ]);
        $user = $createUser->handle($validated['name'], $validated['email']);
        Inertia::flash('passwordLink', $createPasswordLink->handle($user));

        return back();
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        // Fortify lowercases the email on sign in, so it must be stored that way
        $request->merge(['email' => $request->string('email')->lower()->toString()]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class)->ignore($user)],
        ], [
            'email.unique' => 'This email is already used by another user, or by a deleted one',
        ]);
        if ($validated['email'] !== $user->email) {
            // the link belongs to the email, whoever gets this one next must not inherit it
            Password::deleteToken($user);
        }
        $user->update($validated);
        Inertia::flash('toast', [
            'kind' => 'success',
            'title' => 'users.user_updated',
            'description' => 'users.user_updated_description',
            'params' => ['name' => $user->name],
        ]);

        return back();
    }

    public function createPasswordLink(User $user, CreatePasswordLinkAction $createPasswordLink): RedirectResponse
    {
        Inertia::flash('passwordLink', $createPasswordLink->handle($user));

        return back();
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        abort_if($user->is($request->user()), 403);

        $user->delete();
        Inertia::flash('toast', [
            'kind' => 'success',
            'title' => 'users.user_deleted',
            'description' => 'users.user_deleted_description',
            'params' => ['name' => $user->name],
        ]);

        return back();
    }
}
