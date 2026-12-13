<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Concerns\ApiResponses;
use App\Http\Controllers\Controller;
use App\Services\GameStateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class GameStateController extends Controller
{
    use ApiResponses;

    public function __construct(
        private readonly GameStateService $gameStateService,
    ) {}

    public function sync(Request $request): JsonResponse
    {
        return $this->runAction($request, 'sync');
    }

    public function start(Request $request): JsonResponse
    {
        return $this->runAction($request, 'start_game');
    }

    public function selectWord(Request $request): JsonResponse
    {
        $rawChoice = $request->input('word_id', $request->input('word_choice', 0));
        $wordChoice = is_scalar($rawChoice) ? trim((string) $rawChoice) : '0';

        return $this->runAction($request, 'select_word', $wordChoice);
    }

    public function skipTurn(Request $request): JsonResponse
    {
        try {
            $payload = $this->gameStateService->hostSkipTurn($this->currentPlayer($request));

            return $this->successResponse($payload);
        } catch (RuntimeException $e) {
            return $this->errorResponse($e->getMessage(), $e->getCode() ?: 400);
        }
    }

    public function kick(Request $request): JsonResponse
    {
        $rawPlayerId = $request->input('player_id', 0);
        $targetId = is_numeric($rawPlayerId) ? (int) $rawPlayerId : 0;
        if ($targetId <= 0) {
            return $this->errorResponse('Target player_id is required', 422);
        }

        try {
            $payload = $this->gameStateService->hostKickPlayer($this->currentPlayer($request), $targetId);

            return $this->successResponse($payload);
        } catch (RuntimeException $e) {
            return $this->errorResponse($e->getMessage(), $e->getCode() ?: 400);
        }
    }

    public function handle(Request $request): JsonResponse
    {
        $action = is_scalar($request->input('action')) ? (string) $request->input('action', 'sync') : 'sync';
        $rawChoice = $request->filled('word_id') ? $request->input('word_id') : $request->input('word_choice');
        $wordChoice = is_scalar($rawChoice) ? trim((string) $rawChoice) : null;

        return $this->runAction($request, $action, $wordChoice);
    }

    private function runAction(Request $request, string $action, int|string|null $wordChoice = null): JsonResponse
    {
        try {
            $payload = $this->gameStateService->handle(
                player: $this->currentPlayer($request),
                action: $action,
                wordId: $wordChoice,
            );

            return $this->successResponse($payload);
        } catch (RuntimeException $e) {
            return $this->errorResponse($e->getMessage(), $e->getCode() ?: 400);
        }
    }
}
