<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Concerns\ApiResponses;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreChatMessageRequest;
use App\Http\Requests\Api\StoreReactionRequest;
use App\Services\ChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class ChatController extends Controller
{
    use ApiResponses;

    public function __construct(
        private readonly ChatService $chatService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $lastId = (int) $request->query('last_id', 0);
        $messages = $this->chatService->fetchMessages($this->currentPlayer($request), $lastId);

        return $this->successResponse(['messages' => $messages]);
    }

    public function store(StoreChatMessageRequest $request): JsonResponse
    {
        try {
            $this->chatService->sendMessage(
                player: $this->currentPlayer($request),
                rawMessage: $request->validated()['message'],
            );

            return $this->successResponse(['success' => true]);
        } catch (RuntimeException $e) {
            return $this->errorResponse($e->getMessage(), $e->getCode() ?: 400);
        }
    }

    public function reaction(StoreReactionRequest $request): JsonResponse
    {
        $emoji = trim($request->validated()['emoji']);
        if ($emoji === '') {
            return $this->errorResponse('No emoji', 422);
        }

        $this->chatService->sendReaction($this->currentPlayer($request), $emoji);

        return $this->successResponse(['success' => true]);
    }
}
