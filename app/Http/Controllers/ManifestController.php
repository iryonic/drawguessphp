<?php

namespace App\Http\Controllers;

use App\Services\PwaIconService;
use Illuminate\Http\JsonResponse;

class ManifestController extends Controller
{
    public function show(PwaIconService $pwaIcons): JsonResponse
    {
        return response()->json(
            $pwaIcons->buildManifestPayload(),
            200,
            [
                'Content-Type' => 'application/manifest+json; charset=UTF-8',
                'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
                'Pragma' => 'no-cache',
            ],
        );
    }
}
