<?php

namespace App\Logic;

use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class LicenceVerification
{
    public function __construct(public readonly string $enterpriseEndpoint, public readonly string $communityEntrypoint) {}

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
                if ($validUntil == null) {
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
        if ($this->isCached('enterprise', $systemId, $secret)) {
            Log::debug('Cache hit');
        } else {
            Log::debug('Cache miss, sending request');
            try {
                $response = Http::withHeader('Authorization', 'Basic '.base64_encode($systemId.':'.$secret))
                    ->get($this->enterpriseEndpoint)
                    ->throw();
                Log::debug('Caching the request, code received is: '.$response->status());
                $this->cache('enterprise', $systemId, $secret, now()->addDays(2));
            } catch (ConnectionException $e) {
                Log::error('Connection error: '.$e->getMessage());

                return false;
            } catch (RequestException $e) {
                Log::warning("My subscription error for $systemId, error code returned: ".$e->response->status());

                return false;
            }
        }

        return true;
    }

    /**
     * True when the same edition already verified the machine with this secret.
     */
    private function isCached(string $edition, string $systemId, string $secret): bool
    {
        $hash = Cache::get("licence-$edition-$systemId");

        return is_string($hash) && hash_equals($hash, hash('sha256', $secret));
    }

    private function cache(string $edition, string $systemId, string $secret, DateTimeInterface $until): void
    {
        Cache::put("licence-$edition-$systemId", hash('sha256', $secret), $until);
    }
}
