<?php

//
// Copyright (C) 2026 Nethesis S.r.l.
// SPDX-License-Identifier: AGPL-3.0-or-later
//

namespace App\Actions;

use App\Exceptions\NetifydLicenseException;
use App\NetifydLicenseType;
use App\Services\NetifydLicenseRepository;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class GetNetifydLicenseAction
{
    public function __construct(private NetifydLicenseRepository $licenseProvider) {}

    /**
     * Returns the license of the given type from the cache or from netifyd, creating or renewing it when needed.
     *
     * @throws NetifydLicenseException
     */
    public function handle(NetifydLicenseType $licenseType): array
    {
        $configuredEntitlements = $this->licenseProvider->getConfiguredEntitlements($licenseType);
        $now = now()->utc()->startOfDay();

        $license = Cache::get($licenseType->cacheLabel());
        if (! empty($license)) {
            Log::debug('Requested netifyd license found in cache.');
            $expiration = Carbon::createFromTimestampUTC($license['expire_at']['unix'])->startOfDay()->toImmutable();
            if ($expiration <= $now) {
                Log::warning('Found license expired in cache, pruning.');
            } elseif ($this->licenseProvider->entitlementsChanged($license, $configuredEntitlements)) {
                Log::warning('Entitlements have changed for cached license, will refresh.');
            } else {
                return $license;
            }
            Cache::forget($licenseType->cacheLabel());
        }

        Log::debug('Checking remote server for license.');
        $license = array_find($this->licenseProvider->listLicenses(), fn ($item) => $item['issued_to'] == $licenseType->label());
        if (is_null($license)) {
            Log::debug('Netifyd license not found on remote server, creating it.');
            $license = $this->licenseProvider->createLicense($licenseType);
        } elseif ($this->licenseProvider->entitlementsChanged($license, $configuredEntitlements)) {
            Log::warning('Entitlements have changed for remote license, deleting and recreating.');
            try {
                $this->licenseProvider->deleteLicense($license['serial']);
                $license = $this->licenseProvider->createLicense($licenseType);
            } catch (NetifydLicenseException $e) {
                throw new NetifydLicenseException('Could not refresh license due to entitlements change: '.$e->getMessage());
            }
        }

        Log::debug('Netifyd license recovered from remote server, checking if it can be renewed.');
        $expiration = Carbon::createFromTimestampUTC($license['expire_at']['unix'])->startOfDay()->toImmutable();
        $renewalThreshold = $expiration->subDays(floor($licenseType->durationDays() / 2));
        if ($renewalThreshold <= $now) {
            Log::debug('Netifyd license can be renewed, renewing it.');
            try {
                $license = $this->licenseProvider->renewLicense($licenseType, $license['serial']);
            } catch (NetifydLicenseException $e) {
                if ($expiration <= $now) {
                    throw new NetifydLicenseException('License has expired and could not be renewed: '.$e->getMessage());
                }
                Log::warning('License could not be renewed, but is still valid: '.$e->getMessage());
            }
        }
        Cache::put($licenseType->cacheLabel(), $license, now()->addHour());

        return $license;
    }
}
