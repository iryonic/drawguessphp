<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Concerns\ApiResponses;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreFeedbackRequest;
use App\Models\Feedback;
use App\Models\Player;
use Illuminate\Http\JsonResponse;

class FeedbackController extends Controller
{
    use ApiResponses;

    public function store(StoreFeedbackRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $token = $validated['token'] ?? '';

        $playerId = null;
        if (! empty($token)) {
            $playerId = Player::query()->where('session_token', $token)->value('id');
        }

        $username = trim((string) ($validated['username'] ?? ''));
        if ($username === '') {
            $username = 'Anonymous';
        }

        Feedback::query()->create([
            'player_id' => $playerId,
            'username' => mb_substr($username, 0, 50),
            'message' => trim($validated['message']),
            'rating' => (int) ($validated['rating'] ?? 5),
            'created_at' => now(),
        ]);

        return $this->successResponse([
            'success' => true,
            'message' => 'Thank you for your feedback!',
        ]);
    }
}
