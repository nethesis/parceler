<?php

//
// Copyright (C) 2026 Nethesis S.r.l.
// SPDX-License-Identifier: AGPL-3.0-or-later
//

namespace App\Services;

use Exception;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

use function Illuminate\Support\defer;

class NetifydCatalogRepository
{
    public function __construct(private string $endpoint, private string $apiKey) {}

    /**
     * @return array<int, mixed>
     *
     * @throws Exception
     */
    public function applicationsCatalog(): array
    {
        return $this->fetch('applications/catalog', 'netifyd-applications-catalog');
    }

    /**
     * @return array<int, mixed>
     *
     * @throws Exception
     */
    public function applicationsCategories(): array
    {
        return $this->fetch('applications/categories', 'netifyd-applications-categories');
    }

    /**
     * @return array<int, mixed>
     *
     * @throws Exception
     */
    public function protocolsCatalog(): array
    {
        return $this->fetch('protocols/catalog', 'netifyd-protocols-catalog');
    }

    /**
     * @return array<int, mixed>
     *
     * @throws Exception
     */
    public function protocolsCategories(): array
    {
        return $this->fetch('protocols/categories', 'netifyd-protocols-categories');
    }

    /**
     * @return array<int, mixed>
     *
     * @throws Exception
     */
    private function fetch(string $path, string $cacheKey): array
    {
        $cached = Cache::get($cacheKey);
        if (! is_null($cached)) {
            // answer now, a single request asks Netify again once the response is sent, every 10 minutes until it succeeds
            if (Cache::add("$cacheKey-checked", true, now()->addMinutes(10))) {
                defer(fn () => $this->askNetify($path, $cacheKey));
            }

            return $cached;
        }

        return $this->askNetify($path, $cacheKey);
    }

    /**
     * Asks Netify for the catalog, keeping it for 7 days in case the next refreshes fail.
     *
     * @return array<int, mixed>
     *
     * @throws Exception
     */
    private function askNetify(string $path, string $cacheKey): array
    {
        try {
            $data = Http::withHeader('x-api-key', $this->apiKey)
                ->get($this->endpoint.'/api/v2/integrator/'.$path, ['version' => '5.1'])
                ->throw()
                ->json('data');
        } catch (ConnectionException|RequestException $e) {
            throw new Exception('Could not fetch '.$path.' from netifyd: '.$e->getMessage());
        }

        if (empty($data)) {
            throw new Exception('Could not fetch '.$path.' from netifyd: empty response');
        }

        Cache::put($cacheKey, $data, now()->addDays(7));
        Cache::put("$cacheKey-checked", true, now()->addHours(12));

        return $data;
    }
}
