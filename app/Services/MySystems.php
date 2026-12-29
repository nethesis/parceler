<?php

//
// Copyright (C) 2026 Nethesis S.r.l.
// SPDX-License-Identifier: AGPL-3.0-or-later
//

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;

class MySystems
{
    public function __construct(private string $endpoint, private string $apiKey) {}

    /**
     * A page of the NethSecurity systems the owner of the key can see on My, by name, 100 per page at most.
     *
     * @return array{data: array<int, array{system_key: string, name: string, organization: string, version: string}>, total: int}
     *
     * @throws ConnectionException
     * @throws RequestException
     */
    public function search(?string $search, int $page, int $perPage): array
    {
        $response = Http::withToken($this->apiKey)
            ->acceptJson()
            ->timeout(5)
            ->get($this->endpoint.'/systems', [
                'type' => 'nsec',
                'search' => $search,
                'page' => $page,
                'page_size' => $perPage,
                'sort_by' => 'name',
            ])
            ->throw();

        return [
            'data' => Arr::map($response->json('data.systems'), fn (array $system): array => [
                'system_key' => $system['system_key'],
                'name' => $system['name'],
                'organization' => $system['organization']['name'],
                'version' => $system['version'],
            ]),
            'total' => $response->json('data.pagination.total_count'),
        ];
    }
}
