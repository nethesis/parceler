<?php

//
// Copyright (C) 2024 Nethesis S.r.l.
// SPDX-License-Identifier: AGPL-3.0-or-later
//

namespace App\Http\Controllers;

use App\Models\Release;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;

class RepositoryController extends Controller
{
    /**
     * Hands the file of the machine's snapshot to nginx, or redirects to the upstream copy when it isn't mirrored.
     */
    public function __invoke(Request $request, string $repository, string $path): Response|RedirectResponse
    {
        $prefix = config("repositories.repositories.$repository.upstream_prefix");
        abort_if(is_null($prefix), 404);

        $snapshot = Release::pathFor($repository, $request->getUser());
        if (! is_null($snapshot) && Storage::disk('snapshots')->exists("$snapshot/$path")) {
            // empty Content-Type lets nginx pick the file's own type
            return response('', headers: ['X-Accel-Redirect' => "/_snapshots/$snapshot/$path", 'Content-Type' => '']);
        }

        return redirect(Storage::disk('upstream')->url("$prefix/$path"));
    }
}
