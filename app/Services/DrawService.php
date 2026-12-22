<?php

namespace App\Services;

use App\Enums\RoundStatus;
use App\Models\Player;
use App\Models\Round;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DrawService
{
    /**
     * @param  array<int, array<string, float|int>>  $points
     */
    public function recordStroke(
        Player $player,
        string $color,
        int $size,
        array $points,
        int $sequenceId,
        bool $isStart,
        ?string $opId = null,
    ): int {
        $round = $this->requireActiveDrawerRound($player);

        return $this->insertStrokeRow($round->id, [
            'color' => $color,
            'size' => $size,
            'points' => json_encode($points, JSON_THROW_ON_ERROR),
            'sequence_id' => $sequenceId,
            'is_start' => $isStart,
        ], $opId);
    }

    public function recordClear(Player $player, ?string $opId = null): int
    {
        $round = $this->requireActiveDrawerRound($player);

        return $this->insertStrokeRow($round->id, [
            'color' => 'CLEAR',
            'size' => 0,
            'points' => '[]',
            'sequence_id' => 999999,
            'is_start' => false,
        ], $opId);
    }

    public function recordUndo(Player $player, ?string $opId = null): int
    {
        $round = $this->requireActiveDrawerRound($player);

        return $this->insertStrokeRow($round->id, [
            'color' => 'UNDO',
            'size' => 0,
            'points' => '[]',
            'sequence_id' => 888888,
            'is_start' => false,
        ], $opId);
    }

    public function recordFill(Player $player, string $color, float $x, float $y, ?string $opId = null): int
    {
        $round = $this->requireActiveDrawerRound($player);

        return $this->insertStrokeRow($round->id, [
            'color' => 'FILL:'.$color,
            'size' => 0,
            'points' => json_encode([['x' => round($x, 4), 'y' => round($y, 4)]], JSON_THROW_ON_ERROR),
            'sequence_id' => 0,
            'is_start' => true,
        ], $opId);
    }

    /**
     * @return array{round_id: int, strokes: array<int, array<string, mixed>>}
     */
    public function fetchStrokesWithMeta(Player $player, int $lastId, ?int $requestedRoundId = null): array
    {
        $round = DB::table('rounds')
            ->where('room_id', $player->room_id)
            ->orderByDesc('id')
            ->first(['id', 'drawer_id', 'status']);

        if (! $round || ! in_array((string) $round->status, [RoundStatus::Drawing->value, RoundStatus::Ended->value], true)) {
            throw new RuntimeException('Not drawing phase', 400);
        }

        if ($requestedRoundId !== null && $requestedRoundId > 0 && $requestedRoundId !== (int) $round->id) {
            return [
                'round_id' => (int) $round->id,
                'strokes' => [],
            ];
        }

        $rows = DB::table('strokes')
            ->where('round_id', (int) $round->id)
            ->where('id', '>', $lastId)
            ->orderBy('id')
            ->get(['id', 'color', 'size', 'points', 'sequence_id', 'is_start', 'op_id']);

        $strokes = [];
        foreach ($rows as $row) {
            $decoded = is_string($row->points) ? json_decode($row->points, true) : $row->points;
            $strokes[] = [
                'id' => (int) $row->id,
                'color' => (string) $row->color,
                'size' => (int) $row->size,
                'points' => is_array($decoded) ? $decoded : [],
                'seq' => (int) $row->sequence_id,
                'is_start' => (bool) $row->is_start,
                'op_id' => $row->op_id !== null ? (string) $row->op_id : null,
            ];
        }

        return [
            'round_id' => (int) $round->id,
            'strokes' => $strokes,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function fetchStrokes(Player $player, int $lastId): array
    {
        return $this->fetchStrokesWithMeta($player, $lastId)['strokes'];
    }

    /**
     * Insert a stroke row once per (round_id, op_id) without extra cache round-trips.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function insertStrokeRow(int $roundId, array $attributes, ?string $opId): int
    {
        $cleanOp = trim((string) $opId);
        $normalizedOp = $cleanOp !== '' ? mb_substr($cleanOp, 0, 64) : null;

        try {
            return (int) DB::table('strokes')->insertGetId(array_merge($attributes, [
                'round_id' => $roundId,
                'op_id' => $normalizedOp,
                'created_at' => now(),
            ]));
        } catch (UniqueConstraintViolationException|QueryException $e) {
            if ($normalizedOp !== null) {
                $existingId = DB::table('strokes')
                    ->where('round_id', $roundId)
                    ->where('op_id', $normalizedOp)
                    ->value('id');

                if (is_numeric($existingId) && (int) $existingId > 0) {
                    return (int) $existingId;
                }
            }

            throw $e;
        }
    }

    private function requireActiveDrawerRound(Player $player): Round
    {
        $round = Round::query()
            ->where('room_id', $player->room_id)
            ->latest('id')
            ->first(['id', 'drawer_id', 'status']);

        if (! $round || $round->status !== RoundStatus::Drawing) {
            throw new RuntimeException('Not drawing phase', 400);
        }

        if ((int) $round->drawer_id !== $player->id) {
            throw new RuntimeException('Not your turn', 403);
        }

        return $round;
    }
}
