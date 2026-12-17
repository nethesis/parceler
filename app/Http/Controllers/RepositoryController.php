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
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RepositoryController extends Controller
{
    /**
     * Hands the file of the machine's snapshot to nginx (served directly in local), or redirects to the upstream copy when it isn't mirrored.
     */
    public function __invoke(Request $request, string $repository, string $path): Response|RedirectResponse|StreamedResponse
    {
        $prefix = config("repositories.repositories.$repository.upstream_prefix");
        abort_if(is_null($prefix), 404);

        $snapshot = Release::pathFor($repository, $request->getUser());
        if (! is_null($snapshot) && Storage::disk('snapshots')->exists("$snapshot/$path")) {
            if (App::isLocal()) {
                // flysystem can't guess the type of files like .adb and throws
                return Storage::disk('snapshots')->response("$snapshot/$path", headers: ['Content-Type' => 'application/octet-stream']);
            }

            // empty Content-Type lets nginx pick the file's own type
            return response('', headers: ['X-Accel-Redirect' => "/_snapshots/$snapshot/$path", 'Content-Type' => '']);
        }

        return redirect(Storage::disk('upstream')->url("$prefix/$path"));
    }
}
