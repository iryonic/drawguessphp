<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Concerns\ApiResponses;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\FillCanvasRequest;
use App\Http\Requests\Api\StoreStrokeRequest;
use App\Services\DrawService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DrawController extends Controller
{
    use ApiResponses;

    public function __construct(
        private readonly DrawService $drawService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        try {
            $lastId = (int) $request->query('last_id', 0);
            $rawRound = $request->query('round_id');
            $roundId = is_numeric($rawRound) ? (int) $rawRound : null;
            $result = $this->drawService->fetchStrokesWithMeta($this->currentPlayer($request), $lastId, $roundId);

            return $this->successResponse($result);
        } catch (RuntimeException $e) {
            return $this->errorResponse($e->getMessage(), $e->getCode() ?: 400);
        }
    }

    public function store(StoreStrokeRequest $request): JsonResponse
    {
        try {
            $validated = $request->validated();

            $strokeId = $this->drawService->recordStroke(
                player: $this->currentPlayer($request),
                color: $validated['color'],
                size: (int) $validated['size'],
                points: $request->normalizedPoints(),
                sequenceId: (int) ($validated['seq'] ?? 0),
                isStart: filter_var($validated['is_start'] ?? false, FILTER_VALIDATE_BOOLEAN),
                opId: isset($validated['op_id']) ? (string) $validated['op_id'] : null,
            );

            return $this->successResponse(['success' => true, 'id' => $strokeId]);
        } catch (RuntimeException $e) {
            return $this->errorResponse($e->getMessage(), $e->getCode() ?: 400);
        }
    }

    public function clear(Request $request): JsonResponse
    {
        try {
            $rawOp = $request->input('op_id');
            $opId = is_scalar($rawOp) ? mb_substr(trim((string) $rawOp), 0, 64) : null;
            $strokeId = $this->drawService->recordClear($this->currentPlayer($request), $opId);

            return $this->successResponse(['success' => true, 'id' => $strokeId]);
        } catch (RuntimeException $e) {
            return $this->errorResponse($e->getMessage(), $e->getCode() ?: 400);
        }
    }

    public function undo(Request $request): JsonResponse
    {
        try {
            $rawOp = $request->input('op_id');
            $opId = is_scalar($rawOp) ? mb_substr(trim((string) $rawOp), 0, 64) : null;
            $strokeId = $this->drawService->recordUndo($this->currentPlayer($request), $opId);

            return $this->successResponse(['success' => true, 'id' => $strokeId]);
        } catch (RuntimeException $e) {
            return $this->errorResponse($e->getMessage(), $e->getCode() ?: 400);
        }
    }

    public function fill(FillCanvasRequest $request): JsonResponse
    {
        try {
            $validated = $request->validated();

            $strokeId = $this->drawService->recordFill(
                player: $this->currentPlayer($request),
                color: $validated['color'],
                x: (float) $validated['x'],
                y: (float) $validated['y'],
                opId: isset($validated['op_id']) ? (string) $validated['op_id'] : null,
            );

            return $this->successResponse(['success' => true, 'id' => $strokeId]);
        } catch (RuntimeException $e) {
            return $this->errorResponse($e->getMessage(), $e->getCode() ?: 400);
        }
    }

    /**
     * Lightweight room-scoped WebRTC DataChannel signaling relay for sub-15ms canvas streaming.
     */
    public function rtcSignal(Request $request): JsonResponse
    {
        $me = $this->currentPlayer($request);
        $roomId = (int) $me->room_id;
        $peerIds = DB::table('players')
            ->where('room_id', $roomId)
            ->where('id', '!=', $me->id)
            ->pluck('id')
            ->map(static fn ($id): int => (int) $id)
            ->all();

        $outbound = $request->input('outbound', []);
        if (is_array($outbound) && ! empty($outbound) && ! empty($peerIds)) {
            $perTarget = [];
            foreach (array_slice($outbound, 0, 20) as $sig) {
                if (! is_array($sig)) {
                    continue;
                }
                $targetId = (int) ($sig['target_id'] ?? 0);
                $type = (string) ($sig['type'] ?? '');
                if (! in_array($targetId, $peerIds, true) || ! in_array($type, ['offer', 'answer', 'ice', 'bye'], true)) {
                    continue;
                }
                $perTarget[$targetId][] = [
                    'sender_id' => (int) $me->id,
                    'type' => $type,
                    'payload' => isset($sig['payload']) ? mb_substr((string) $sig['payload'], 0, 16000) : null,
                ];
            }

            foreach ($perTarget as $targetId => $items) {
                $pairKey = "rtc_draw:pair:{$roomId}:{$me->id}:{$targetId}";
                $existing = Cache::get($pairKey, []);
                $merged = array_merge(is_array($existing) ? $existing : [], $items);
                if (count($merged) > 30) {
                    $merged = array_slice($merged, -30);
                }
                Cache::put($pairKey, $merged, 30);
            }
        }

        $signals = [];
        foreach ($peerIds as $peerId) {
            $pairKey = "rtc_draw:pair:{$roomId}:{$peerId}:{$me->id}";
            $pairSignals = Cache::pull($pairKey, []);
            if (is_array($pairSignals) && ! empty($pairSignals)) {
                foreach ($pairSignals as $item) {
                    $signals[] = $item;
                }
            }
        }

        return $this->successResponse([
            'signals' => $signals,
        ]);
    }
}
