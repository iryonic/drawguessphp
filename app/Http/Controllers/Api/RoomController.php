<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Concerns\ApiResponses;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\JoinRoomRequest;
use App\Http\Requests\Api\StoreRoomRequest;
use App\Models\Setting;
use App\Services\RoomService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class RoomController extends Controller
{
    use ApiResponses;

    public function __construct(
        private readonly RoomService $roomService,
    ) {}

    public function publicRooms(): JsonResponse
    {
        $enabled = Setting::getBool('allow_public_rooms', true);

        return $this->successResponse([
            'enabled' => $enabled,
            'rooms' => $enabled ? $this->roomService->listPublicRooms() : [],
        ]);
    }

    public function store(StoreRoomRequest $request): JsonResponse
    {
        $validated = $request->validated();

        try {
            $defaultRounds = max(1, Setting::getInt('default_max_rounds', 3));
            $defaultDuration = max(15, Setting::getInt('default_round_duration', 60));
            $defaultPlayers = max(2, Setting::getInt('default_max_players', 8));
            $defaultDifficulty = Setting::getString('default_word_difficulty', 'mixed');

            $data = $this->roomService->createRoom(
                username: trim($validated['username']),
                avatar: ($validated['avatar'] ?? '') ?: '🐱',
                maxRounds: (int) ($validated['max_rounds'] ?? $defaultRounds),
                roundDuration: (int) ($validated['round_duration'] ?? $defaultDuration),
                maxPlayers: (int) ($validated['max_players'] ?? $defaultPlayers),
                wordDifficulty: (string) ($validated['word_difficulty'] ?? $defaultDifficulty),
                isPublic: filter_var($validated['is_public'] ?? false, FILTER_VALIDATE_BOOLEAN),
                roomName: $validated['room_name'] ?? null,
                wordCategory: (string) ($validated['word_category'] ?? 'all'),
                customWords: (string) ($validated['custom_words'] ?? ''),
                allowMidgameJoin: array_key_exists('allow_midgame_join', $validated)
                    ? filter_var($validated['allow_midgame_join'], FILTER_VALIDATE_BOOLEAN)
                    : true,
            );

            return $this->successResponse($data);
        } catch (RuntimeException $e) {
            return $this->errorResponse($e->getMessage(), $e->getCode() ?: 400);
        }
    }

    public function quickPlay(Request $request): JsonResponse
    {
        $rawUsername = $request->input('username');
        $rawAvatar = $request->input('avatar');
        $username = is_string($rawUsername) ? trim($rawUsername) : '';
        $avatar = is_string($rawAvatar) && trim($rawAvatar) !== '' ? trim($rawAvatar) : '🐱';

        if ($username === '') {
            return $this->errorResponse('Username is required', 422);
        }

        try {
            $data = $this->roomService->quickPlay(
                username: mb_substr($username, 0, 50),
                avatar: mb_substr($avatar, 0, 255),
            );

            return $this->successResponse($data);
        } catch (RuntimeException $e) {
            return $this->errorResponse($e->getMessage(), $e->getCode() ?: 400);
        }
    }

    public function join(JoinRoomRequest $request): JsonResponse
    {
        $validated = $request->validated();

        try {
            $data = $this->roomService->joinRoom(
                username: trim($validated['username']),
                roomCode: $validated['room_code'],
                avatar: ($validated['avatar'] ?? '') ?: '🐱',
            );

            return $this->successResponse($data);
        } catch (RuntimeException $e) {
            return $this->errorResponse($e->getMessage(), $e->getCode() ?: 400);
        }
    }

    public function leave(Request $request): JsonResponse
    {
        $this->roomService->leaveRoom($this->currentPlayer($request));

        return $this->successResponse(['success' => true]);
    }
}
