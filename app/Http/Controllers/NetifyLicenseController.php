<?php

//
// Copyright (C) 2026 Nethesis S.r.l.
// SPDX-License-Identifier: AGPL-3.0-or-later
//

namespace App\Http\Controllers;

use App\Actions\GetNetifydLicenseAction;
use App\Exceptions\NetifydLicenseException;
use App\NetifydLicenseType;
use Illuminate\Http\JsonResponse;

class NetifyLicenseController extends Controller
{
    public function community(GetNetifydLicenseAction $getLicense): JsonResponse
    {
        return $this->run($getLicense, NetifydLicenseType::COMMUNITY);
    }

    private function run(GetNetifydLicenseAction $getLicense, NetifydLicenseType $licenseType): JsonResponse
    {
        try {
            return response()->json($getLicense->handle($licenseType));
        } catch (NetifydLicenseException $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function enterprise(GetNetifydLicenseAction $getLicense): JsonResponse
    {
        return $this->run($getLicense, NetifydLicenseType::ENTERPRISE);
    }
}
