<?php

//
// Copyright (C) 2024 Nethesis S.r.l.
// SPDX-License-Identifier: AGPL-3.0-or-later
//

namespace App\Http\Middleware;

use App\Services\LicenceVerification;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnterpriseLicenceCheck
{
    public function __construct(private readonly LicenceVerification $licenceVerification) {}

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $systemId = $request->headers->get('php-auth-user');
        $secret = $request->headers->get('php-auth-pw');
        abort_unless($this->licenceVerification->enterpriseCheck($systemId, $secret), 401, 'Unauthorized.');

        return $next($request);
    }
}
