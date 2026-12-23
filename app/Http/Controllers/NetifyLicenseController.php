<?php

//
// Copyright (C) 2026 Nethesis S.r.l.
// SPDX-License-Identifier: AGPL-3.0-or-later
//

namespace App\Http\Controllers;

use App\NetifydLicenseType;
use App\Services\NetifydLicenseRepository;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class NetifyLicenseController extends Controller
{
    public function community(NetifydLicenseRepository $licenseProvider): JsonResponse
    {
        return $this->run($licenseProvider, NetifydLicenseType::COMMUNITY);
    }

    private function run(NetifydLicenseRepository $licenseProvider, NetifydLicenseType $licenseType): JsonResponse
    {
        // If license is in cache, validate and return it.
        $license = Cache::get($licenseType->cacheLabel());
        if (! empty($license)) {
            Log::debug('Requested netifyd license found in cache.');
            $expiration = Carbon::createFromTimestampUTC($license['expire_at']['unix'])->startOfDay()->toImmutable();
            // License is still valid, validate entitlements and return it.
            if ($expiration > now()->utc()->startOfDay()) {
                // Check if entitlements have changed
                $configuredEntitlements = $licenseProvider->getConfiguredEntitlements($licenseType);
                if ($licenseProvider->entitlementsChanged($license, $configuredEntitlements)) {
                    Log::warning('Entitlements have changed for cached license, will refresh.');
                    Cache::forget($licenseType->cacheLabel());
                    // Continue to remote refresh logic
                } else {
                    return response()->json($license);
                }
            } else {
                Log::warning('Found license expired in cache, pruning.');
                Cache::forget($licenseType->cacheLabel());
            }
        }

        Log::debug('Checking remote server for license.');
        // Check if the license is on the remote server.
        try {
            $licenses = $licenseProvider->listLicenses();
        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
        $license = array_find($licenses, fn ($item) => $item['issued_to'] == $licenseType->label());
        // If it doesn't exist, create it.
        if (is_null($license)) {
            Log::debug('Netifyd license not found on remote server, creating it.');
            try {
                $license = $licenseProvider->createLicense($licenseType);
            } catch (Exception $e) {
                return response()->json(['message' => $e->getMessage()], 500);
            }
        } else {
            // Check if entitlements have changed on existing license
            $configuredEntitlements = $licenseProvider->getConfiguredEntitlements($licenseType);
            if ($licenseProvider->entitlementsChanged($license, $configuredEntitlements)) {
                Log::warning('Entitlements have changed for remote license, deleting and recreating.');
                try {
                    $licenseProvider->deleteLicense($license['serial']);
                    $license = $licenseProvider->createLicense($licenseType);
                } catch (Exception $e) {
                    return response()->json(['message' => 'Could not refresh license due to entitlements change: '.$e->getMessage()], 500);
                }
            }
        }
        // Got license, checking if everything is in place.
        Log::debug('Netifyd license recovered from remote server, checking if it can be renewed.');
        $expiration = Carbon::createFromTimestampUTC($license['expire_at']['unix'])->startOfDay()->toImmutable();
        $renewalThreshold = $expiration->subDays(floor($licenseType->durationDays() / 2));
        $now = now()->utc()->startOfDay();
        if ($renewalThreshold <= $now) {
            Log::debug('Netifyd license can be renewed, renewing it.');
            try {
                $license = $licenseProvider->renewLicense($licenseType, $license['serial']);
            } catch (Exception $e) {
                if ($expiration <= $now) {
                    return response()->json(['message' => 'License has expired and could not be renewed: '.$e->getPrevious()?->getMessage()], 500);
                } else {
                    Log::warning('License could not be renewed, but is still valid: '.$e->getPrevious()?->getMessage());
                }
            }
        }
        Cache::put($licenseType->cacheLabel(), $license, now()->addHour());

        return response()->json($license);
    }

    public function enterprise(NetifydLicenseRepository $licenseProvider): JsonResponse
    {
        return $this->run($licenseProvider, NetifydLicenseType::ENTERPRISE);
    }
}
