<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Concerns\ApiResponses;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\FillCanvasRequest;
use App\Http\Requests\Api\StoreStrokeRequest;
use App\Services\DrawService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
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
            $strokes = $this->drawService->fetchStrokes($this->currentPlayer($request), $lastId);

            return $this->successResponse(['strokes' => $strokes]);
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
            );

            return $this->successResponse(['success' => true, 'id' => $strokeId]);
        } catch (RuntimeException $e) {
            return $this->errorResponse($e->getMessage(), $e->getCode() ?: 400);
        }
    }

    public function clear(Request $request): JsonResponse
    {
        try {
            $strokeId = $this->drawService->recordClear($this->currentPlayer($request));

            return $this->successResponse(['success' => true, 'id' => $strokeId]);
        } catch (RuntimeException $e) {
            return $this->errorResponse($e->getMessage(), $e->getCode() ?: 400);
        }
    }

    public function undo(Request $request): JsonResponse
    {
        try {
            $strokeId = $this->drawService->recordUndo($this->currentPlayer($request));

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
            );

            return $this->successResponse(['success' => true, 'id' => $strokeId]);
        } catch (RuntimeException $e) {
            return $this->errorResponse($e->getMessage(), $e->getCode() ?: 400);
        }
    }
}
