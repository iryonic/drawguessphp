<?php

namespace App\Services;

use App\Enums\RoundStatus;
use App\Models\Player;
use App\Models\Round;
use App\Models\Stroke;
use Illuminate\Support\Facades\Cache;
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

        if ($existingId = $this->findCachedOpStroke($round->id, $player->id, $opId)) {
            return $existingId;
        }

        $stroke = Stroke::query()->create([
            'round_id' => $round->id,
            'color' => $color,
            'size' => $size,
            'points' => $points,
            'sequence_id' => $sequenceId,
            'is_start' => $isStart,
            'created_at' => now(),
        ]);

        $this->cacheOpStroke($round->id, $player->id, $opId, $stroke->id);

        return $stroke->id;
    }

    public function recordClear(Player $player, ?string $opId = null): int
    {
        $round = $this->requireActiveDrawerRound($player);

        if ($existingId = $this->findCachedOpStroke($round->id, $player->id, $opId)) {
            return $existingId;
        }

        $stroke = Stroke::query()->create([
            'round_id' => $round->id,
            'color' => 'CLEAR',
            'size' => 0,
            'points' => [],
            'sequence_id' => 999999,
            'is_start' => false,
            'created_at' => now(),
        ]);

        $this->cacheOpStroke($round->id, $player->id, $opId, $stroke->id);

        return $stroke->id;
    }

    public function recordUndo(Player $player, ?string $opId = null): int
    {
        $round = $this->requireActiveDrawerRound($player);

        if ($existingId = $this->findCachedOpStroke($round->id, $player->id, $opId)) {
            return $existingId;
        }

        $stroke = Stroke::query()->create([
            'round_id' => $round->id,
            'color' => 'UNDO',
            'size' => 0,
            'points' => [],
            'sequence_id' => 888888,
            'is_start' => false,
            'created_at' => now(),
        ]);

        $this->cacheOpStroke($round->id, $player->id, $opId, $stroke->id);

        return $stroke->id;
    }

    public function recordFill(Player $player, string $color, float $x, float $y, ?string $opId = null): int
    {
        $round = $this->requireActiveDrawerRound($player);

        if ($existingId = $this->findCachedOpStroke($round->id, $player->id, $opId)) {
            return $existingId;
        }

        $stroke = Stroke::query()->create([
            'round_id' => $round->id,
            'color' => 'FILL:'.$color,
            'size' => 0,
            'points' => [['x' => $x, 'y' => $y]],
            'sequence_id' => 0,
            'is_start' => true,
            'created_at' => now(),
        ]);

        $this->cacheOpStroke($round->id, $player->id, $opId, $stroke->id);

        return $stroke->id;
    }

    /**
     * @return array{round_id: int, strokes: array<int, array<string, mixed>>}
     */
    public function fetchStrokesWithMeta(Player $player, int $lastId, ?int $requestedRoundId = null): array
    {
        $round = Round::query()
            ->where('room_id', $player->room_id)
            ->latest('id')
            ->first(['id', 'drawer_id', 'status']);

        if (! $round || ! in_array($round->status, [RoundStatus::Drawing, RoundStatus::Ended], true)) {
            throw new RuntimeException('Not drawing phase', 400);
        }

        if ($requestedRoundId !== null && $requestedRoundId > 0 && $requestedRoundId !== (int) $round->id) {
            return [
                'round_id' => (int) $round->id,
                'strokes' => [],
            ];
        }

        $strokes = Stroke::query()
            ->where('round_id', $round->id)
            ->where('id', '>', $lastId)
            ->orderBy('id')
            ->get(['id', 'color', 'size', 'points', 'sequence_id', 'is_start'])
            ->map(static fn (Stroke $stroke): array => [
                'id' => $stroke->id,
                'color' => $stroke->color,
                'size' => $stroke->size,
                'points' => $stroke->points ?? [],
                'seq' => (int) $stroke->sequence_id,
                'is_start' => $stroke->is_start,
            ])
            ->all();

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

    private function findCachedOpStroke(int $roundId, int $playerId, ?string $opId): ?int
    {
        $clean = trim((string) $opId);
        if ($clean === '') {
            return null;
        }

        $cached = Cache::get("draw:op:{$roundId}:{$playerId}:{$clean}");

        return is_numeric($cached) && (int) $cached > 0 ? (int) $cached : null;
    }

    private function cacheOpStroke(int $roundId, int $playerId, ?string $opId, int $strokeId): void
    {
        $clean = trim((string) $opId);
        if ($clean === '') {
            return;
        }

        Cache::put("draw:op:{$roundId}:{$playerId}:{$clean}", $strokeId, 120);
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
