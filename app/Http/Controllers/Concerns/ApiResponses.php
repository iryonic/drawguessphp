<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Player;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

trait ApiResponses
{
    protected function successResponse(mixed $data = [], int $status = 200): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $data,
        ], $status);
    }

    protected function errorResponse(string $message, int $status = 400): JsonResponse
    {
        return response()->json([
            'success' => false,
            'error' => $message,
        ], $status);
    }

    protected function currentPlayer(Request $request): Player
    {
        /** @var Player $player */
        $player = $request->attributes->get('player');

        return $player;
    }
}
