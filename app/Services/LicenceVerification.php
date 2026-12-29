<?php

//
// Copyright (C) 2024 Nethesis S.r.l.
// SPDX-License-Identifier: AGPL-3.0-or-later
//

namespace App\Services;

use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

use function Illuminate\Support\defer;

class LicenceVerification
{
    public function __construct(
        public readonly string $enterpriseEndpoint,
        public readonly string $communityEntrypoint,
        public readonly string $enterpriseMyEndpoint,
    ) {}

    public function communityCheck(string $systemId, string $secret): bool
    {
        if ($this->isCached('community', $systemId, $secret)) {
            Log::debug('Cache hit');
        } else {
            Log::debug('Cache miss, sending request');
            try {
                $response = Http::withHeader('Authorization', 'token '.$secret)
                    ->get($this->communityEntrypoint)
                    ->throw();
                $validUntil = $response->json('subscription.valid_until');
                if (empty($validUntil)) {
                    Log::error('Invalid response from the server.');

                    return false;
                } else {
                    $validUntil = Carbon::parse($validUntil);
                    if (now()->greaterThan($validUntil)) {
                        Log::warning("Subscription for $systemId is expired.");

                        return false;
                    }
                }
                Log::debug('Subscription is valid, caching the request until expiry.');
                $this->cache('community', $systemId, $secret, $validUntil);
            } catch (ConnectionException $e) {
                Log::error('Connection error: '.$e->getMessage());

                return false;
            } catch (RequestException $e) {
                Log::warning('My subscription error, error code returned: '.$e->response->status());

                return false;
            }
        }

        return true;
    }

    public function enterpriseCheck(string $systemId, string $secret): bool
    {
        $cached = $this->cached('enterprise', $systemId, $secret);
        if (! is_null($cached)) {
            Log::debug('Cache hit');
            // verified over a day ago: answer now, ask My again once the response is sent, one request per machine
            if ($cached['checked_at'] < now()->subDay()->getTimestamp() && Cache::add("licence-recheck-enterprise-$systemId", true, 600)) {
                defer(fn () => $this->recheckEnterprise($systemId, $secret));
            }

            return true;
        }

        Log::debug('Cache miss, sending request');
        try {
            if (! $this->askEnterprise($systemId, $secret)) {
                Log::warning("My refused $systemId, not registered.");

                return false;
            }
        } catch (ConnectionException $e) {
            Log::error('Connection error: '.$e->getMessage());

            return false;
        } catch (RequestException $e) {
            Log::warning("My subscription error for $systemId, error code returned: ".$e->response->status());

            return false;
        }

        return true;
    }

    /**
     * Asks My about the machine, caching the answer when valid: NETH- system keys go to the new My, the rest to the old one.
     *
     * @throws ConnectionException
     * @throws RequestException
     */
    private function askEnterprise(string $systemId, string $secret): bool
    {
        $request = Http::withHeader('Authorization', 'Basic '.base64_encode($systemId.':'.$secret));
        if (str_starts_with($systemId, 'NETH-')) {
            $response = $request->get($this->enterpriseMyEndpoint)->throw();
            if ($response->json('data.registered') !== true) {
                return false;
            }
        } else {
            $request->get($this->enterpriseEndpoint)->throw();
        }
        // spread over a day, so the machines verified in the same burst don't expire together
        $this->cache('enterprise', $systemId, $secret, now()->addDays(2)->addSeconds(random_int(0, 86400)));

        return true;
    }

    private function recheckEnterprise(string $systemId, string $secret): void
    {
        try {
            if (! $this->askEnterprise($systemId, $secret)) {
                Cache::forget("licence-enterprise-$systemId");
                Log::warning("My refused $systemId, not registered.");
            }
        } catch (ConnectionException $e) {
            Log::error('Connection error: '.$e->getMessage());
        } catch (RequestException $e) {
            // only My refusing the machine revokes it, its own failures keep the previous check
            if ($e->response->clientError()) {
                Cache::forget("licence-enterprise-$systemId");
            }
            Log::warning("My subscription error for $systemId, error code returned: ".$e->response->status());
        }
    }

    /**
     * True when the same edition already verified the machine with this secret.
     */
    private function isCached(string $edition, string $systemId, string $secret): bool
    {
        return ! is_null($this->cached($edition, $systemId, $secret));
    }

    /**
     * The cached check of the machine for the edition, null when it wasn't verified with this secret.
     *
     * @return array{hash: string, checked_at: int}|null
     */
    private function cached(string $edition, string $systemId, string $secret): ?array
    {
        $cached = Cache::get("licence-$edition-$systemId");
        if (! is_array($cached) || ! hash_equals($cached['hash'], hash('sha256', $secret))) {
            return null;
        }

        return $cached;
    }

    private function cache(string $edition, string $systemId, string $secret, DateTimeInterface $until): void
    {
        Cache::put("licence-$edition-$systemId", ['hash' => hash('sha256', $secret), 'checked_at' => now()->getTimestamp()], $until);
    }
}
