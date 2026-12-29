<?php

//
// Copyright (C) 2026 Nethesis S.r.l.
// SPDX-License-Identifier: AGPL-3.0-or-later
//

namespace App\Services;

use GuzzleHttp\Psr7\Query;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;

class MySystems
{
    public function __construct(private string $endpoint, private string $apiKey) {}

    /**
     * A page of the NethSecurity systems the owner of the key can see on My, by FQDN, 100 per page at most.
     * With organizations, only their systems and the ones of the organizations below them.
     *
     * @param  array<int, string>  $organizationIds
     * @return array{data: array<int, array{system_key: string, name: string, fqdn: string|null, organization: string, version: string}>, total: int}
     *
     * @throws ConnectionException
     * @throws RequestException
     */
    public function search(?string $search, array $organizationIds, int $page, int $perPage): array
    {
        $response = $this->get('/systems', [
            'type' => 'nsec',
            'search' => $search,
            'organization_id' => $organizationIds,
            'include_hierarchy' => 'true',
            'page' => $page,
            'page_size' => $perPage,
            'sort_by' => 'fqdn',
        ]);

        return [
            'data' => Arr::map($response->json('data.systems'), fn (array $system): array => [
                'system_key' => $system['system_key'],
                'name' => $system['name'],
                'fqdn' => $system['fqdn'] ?: null,
                'organization' => $system['organization']['name'],
                'version' => $system['version'],
            ]),
            'total' => $response->json('data.pagination.total_count'),
        ];
    }

    /**
     * The first 50 organizations that match the search, by name.
     *
     * @return array<int, array{id: string, name: string, type: string}>
     *
     * @throws ConnectionException
     * @throws RequestException
     */
    public function organizations(?string $search): array
    {
        $response = $this->get('/organizations', [
            'type' => ['distributor', 'reseller', 'customer'],
            'search' => $search,
            'page_size' => 50,
            'sort_by' => 'name',
        ]);

        return Arr::map($response->json('data.organizations'), fn (array $organization): array => [
            'id' => $organization['logto_id'],
            'name' => $organization['name'],
            'type' => $organization['type'],
        ]);
    }

    /**
     * @param  array<string, string|int|array<int, string>|null>  $query
     *
     * @throws ConnectionException
     * @throws RequestException
     */
    private function get(string $path, array $query): Response
    {
        // My wants the lists as a repeated parameter, without the brackets PHP adds
        return Http::withToken($this->apiKey)
            ->acceptJson()
            ->timeout(5)
            ->get($this->endpoint.$path, Query::build(array_filter($query, fn ($value): bool => ! is_null($value))))
            ->throw();
    }
}
