<?php

//
// Copyright (C) 2026 Nethesis S.r.l.
// SPDX-License-Identifier: AGPL-3.0-or-later
//

namespace App\Services;

use App\Entitlements;
use App\Exceptions\NetifydLicenseException;
use App\NetifydLicenseType;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

class NetifydLicenseRepository
{
    public function __construct(private string $endpoint, private string $apiKey) {}

    /**
     * @throws NetifydLicenseException
     */
    public function listLicenses(): array
    {
        try {
            return Http::withHeader('x-api-key', $this->apiKey)
                ->get($this->endpoint.'/api/v2/integrator/licenses?format=netifyd')
                ->throw()
                ->json('data');
        } catch (ConnectionException|RequestException $e) {
            throw new NetifydLicenseException('Could not list licenses from netifyd: '.$e->getMessage());
        }
    }

    /**
     * @throws NetifydLicenseException
     */
    public function createLicense(NetifydLicenseType $licenseType): array
    {
        try {
            return Http::withHeader('x-api-key', $this->apiKey)
                ->post($this->endpoint.'/api/v2/integrator/licenses', [
                    'format' => 'object',
                    'issued_to' => $licenseType->label(),
                    'duration_days' => $licenseType->durationDays(),
                    'description' => 'License provided to '.$licenseType->label().' instances.',
                    'entitlements' => $this->getConfiguredEntitlements($licenseType),
                ])->throw()
                ->json('data');
        } catch (ConnectionException|RequestException $e) {
            throw new NetifydLicenseException('Could not create license on netifyd: '.$e->getMessage());
        }
    }

    /**
     * @throws NetifydLicenseException
     */
    public function renewLicense(NetifydLicenseType $licenseType, string $serial): array
    {
        try {
            return Http::withHeader('x-api-key', $this->apiKey)
                ->post($this->endpoint.'/api/v2/integrator/licenses/'.$serial.'/renew', [
                    'expire_at' => now()->utc()->startOfDay()->addDays($licenseType->durationDays())->subDay()->toDateString(),
                ])->throw()
                ->json('data');

        } catch (ConnectionException|RequestException $e) {
            throw new NetifydLicenseException('Could not renew license on netifyd: '.$e->getMessage());
        }
    }

    /**
     * Get configured entitlements for a license type.
     *
     * @return array<string>
     */
    public function getConfiguredEntitlements(NetifydLicenseType $licenseType): array
    {
        return Entitlements::for($licenseType);
    }

    /**
     * Check if any configured entitlement is missing from the license response.
     */
    public function entitlementsChanged(array $license, array $configuredEntitlements): bool
    {
        foreach ($configuredEntitlements as $entitlement) {
            if (! array_key_exists($entitlement, $license)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Delete a license by serial.
     *
     * @throws NetifydLicenseException
     */
    public function deleteLicense(string $serial): void
    {
        try {
            Http::withHeader('x-api-key', $this->apiKey)
                ->delete($this->endpoint.'/api/v2/integrator/licenses/'.$serial)
                ->throw();
        } catch (ConnectionException|RequestException $e) {
            throw new NetifydLicenseException('Could not delete license on netifyd: '.$e->getMessage());
        }
    }
}
