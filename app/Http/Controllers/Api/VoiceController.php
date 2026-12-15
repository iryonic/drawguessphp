<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Concerns\ApiResponses;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\SyncVoiceRequest;
use App\Http\Requests\Api\UpdateVoiceStateRequest;
use App\Services\VoiceService;
use Illuminate\Http\JsonResponse;
use RuntimeException;

class VoiceController extends Controller
{
    use ApiResponses;

    public function __construct(
        private readonly VoiceService $voiceService,
    ) {}

    public function updateState(UpdateVoiceStateRequest $request): JsonResponse
    {
        try {
            $validated = $request->validated();
            $joined = array_key_exists('joined', $validated) && $validated['joined'] !== null
                ? filter_var($validated['joined'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE)
                : null;
            $muted = array_key_exists('muted', $validated) && $validated['muted'] !== null
                ? filter_var($validated['muted'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE)
                : null;

            $payload = $this->voiceService->updateState($this->currentPlayer($request), $joined, $muted);

            return $this->successResponse($payload);
        } catch (RuntimeException $e) {
            return $this->errorResponse($e->getMessage(), $e->getCode() ?: 400);
        }
    }

    public function sync(SyncVoiceRequest $request): JsonResponse
    {
        try {
            $validated = $request->validated();
            $lastId = (int) ($validated['last_signal_id'] ?? 0);
            $outbound = is_array($validated['outbound'] ?? null) ? $validated['outbound'] : [];

            $payload = $this->voiceService->sync($this->currentPlayer($request), $lastId, $outbound);

            return $this->successResponse($payload);
        } catch (RuntimeException $e) {
            return $this->errorResponse($e->getMessage(), $e->getCode() ?: 400);
        }
    }
}
