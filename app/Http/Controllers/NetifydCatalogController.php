<?php

//
// Copyright (C) 2026 Nethesis S.r.l.
// SPDX-License-Identifier: AGPL-3.0-or-later
//

namespace App\Http\Controllers;

use App\Services\NetifydCatalogRepository;
use Exception;
use Illuminate\Http\JsonResponse;

class NetifydCatalogController extends Controller
{
    public function applicationsCatalog(NetifydCatalogRepository $catalog): JsonResponse
    {
        try {
            return response()->json($catalog->applicationsCatalog());
        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function applicationsCategories(NetifydCatalogRepository $catalog): JsonResponse
    {
        try {
            return response()->json($catalog->applicationsCategories());
        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function protocolsCatalog(NetifydCatalogRepository $catalog): JsonResponse
    {
        try {
            return response()->json($catalog->protocolsCatalog());
        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function protocolsCategories(NetifydCatalogRepository $catalog): JsonResponse
    {
        try {
            return response()->json($catalog->protocolsCategories());
        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }
}
