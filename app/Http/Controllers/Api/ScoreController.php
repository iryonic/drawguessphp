<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Concerns\ApiResponses;
use App\Http\Controllers\Controller;
use App\Models\Player;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ScoreController extends Controller
{
    use ApiResponses;

    public function show(Request $request, ?int $roomId = null): JsonResponse
    {
        $player = $this->currentPlayer($request);
        $resolvedRoomId = $roomId ?? $player->room_id;

        if ($resolvedRoomId !== $player->room_id) {
            return $this->errorResponse('Forbidden', 403);
        }

        $leaderboard = Player::query()
            ->where('room_id', $resolvedRoomId)
            ->orderByDesc('score')
            ->get(['username', 'avatar', 'score'])
            ->all();

        return $this->successResponse(['leaderboard' => $leaderboard]);
    }
}
