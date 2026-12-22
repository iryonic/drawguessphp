<?php

namespace App\Services;

use App\Enums\MessageType;
use App\Enums\RoomDifficulty;
use App\Enums\RoomStatus;
use App\Enums\RoundStatus;
use App\Models\Message;
use App\Models\Player;
use App\Models\Room;
use App\Models\Round;
use App\Models\Setting;
use App\Models\Word;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class GameStateService
{
    public function __construct(
        private readonly RoomService $roomService,
        private readonly VoiceService $voiceService,
    ) {}

    /**
     * Synchronize game state and optionally execute a player action.
     *
     * @return array<string, mixed>
     */
    public function handle(Player $player, string $action = 'sync', int|string|null $wordId = null): array
    {
        if (random_int(1, 500) === 1) {
            $this->roomService->cleanupInactive();
        }

        $roomId = $player->room_id;
        $playerId = $player->id;

        $stalePurgeSeconds = max(60, Setting::getInt('stale_player_purge_seconds', 180));

        DB::transaction(function () use ($player, $roomId, $playerId, $action, $wordId, $stalePurgeSeconds): void {
            Player::query()
                ->where('id', '!=', $playerId)
                ->where('last_active', '<', now()->subSeconds($stalePurgeSeconds))
                ->delete();

            $player->update(['last_active' => now()]);

            $room = Room::query()->whereKey($roomId)->lockForUpdate()->first();
            if (! $room) {
                throw new RuntimeException('Room not found', 404);
            }

            $isHost = $this->pruneInactiveRoomPlayersAndMigrateHost($room, $playerId, $player->is_host);

            if ($action === 'start_game' && $isHost) {
                $this->startGame($room);
            } elseif ($action === 'select_word' && $wordId !== null) {
                $this->selectWord($room, $playerId, $wordId);
            }

            $this->advanceStateMachine($room);
            $this->voiceService->clearRoomVoiceIfDisallowed($room->fresh() ?? $room);
        });

        return $this->buildPayload($roomId, $playerId);
    }

    /**
     * Allow the active room host to skip the current turn cleanly.
     *
     * @return array<string, mixed>
     */
    public function hostSkipTurn(Player $actor): array
    {
        if (! Setting::getBool('skip_turn_enabled', true)) {
            throw new RuntimeException('Skip Turn is currently disabled by administrator', 403);
        }

        DB::transaction(function () use ($actor): void {
            $locked = Room::query()->whereKey($actor->room_id)->lockForUpdate()->first();
            if (! $locked) {
                throw new RuntimeException('Room not found', 404);
            }

            if ((int) $locked->host_id !== $actor->id && ! $actor->is_host) {
                throw new RuntimeException('Only the room host can skip turns', 403);
            }

            if ($locked->status !== RoomStatus::Playing) {
                throw new RuntimeException('No active turn to skip', 400);
            }

            Message::query()->create([
                'room_id' => $locked->id,
                'message' => "{$actor->username} (host) skipped the turn",
                'type' => MessageType::System,
                'created_at' => now(),
            ]);

            $this->startNextTurn($locked);
        });

        return $this->buildPayload($actor->room_id, $actor->id);
    }

    /**
     * Allow the active room host to kick another player from the room.
     *
     * @return array<string, mixed>
     */
    public function hostKickPlayer(Player $actor, int $targetPlayerId): array
    {
        DB::transaction(function () use ($actor, $targetPlayerId): void {
            $locked = Room::query()->whereKey($actor->room_id)->lockForUpdate()->first();
            if (! $locked) {
                throw new RuntimeException('Room not found', 404);
            }

            if ((int) $locked->host_id !== $actor->id && ! $actor->is_host) {
                throw new RuntimeException('Only the room host can kick players', 403);
            }

            if ($targetPlayerId === $actor->id) {
                throw new RuntimeException('Host cannot kick themselves', 422);
            }

            $target = Player::query()
                ->where('room_id', $locked->id)
                ->whereKey($targetPlayerId)
                ->first();

            if (! $target) {
                throw new RuntimeException('Player not found in this room', 404);
            }

            $activeRound = Round::query()
                ->where('room_id', $locked->id)
                ->where('status', '!=', RoundStatus::GameOver)
                ->latest('id')
                ->first();

            $wasCurrentDrawer = $activeRound
                && (int) $activeRound->drawer_id === $target->id
                && in_array($activeRound->status, [RoundStatus::Choosing, RoundStatus::Countdown, RoundStatus::Drawing], true);

            $this->roomService->kickPlayerByHost($target);

            if ($wasCurrentDrawer && $locked->status === RoomStatus::Playing) {
                $this->startNextTurn($locked);
            }
        });

        return $this->buildPayload($actor->room_id, $actor->id);
    }

    private function pruneInactiveRoomPlayersAndMigrateHost(Room $room, int $currentPlayerId, bool $isHost): bool
    {
        $timeoutSeconds = max(15, Setting::getInt('player_timeout_seconds', 90));

        $inactivePlayers = Player::query()
            ->where('room_id', $room->id)
            ->where('id', '!=', $currentPlayerId)
            ->where('last_active', '<', now()->subSeconds($timeoutSeconds))
            ->get();

        foreach ($inactivePlayers as $inactive) {
            $username = $inactive->username;
            $inactive->delete();

            Message::query()->create([
                'room_id' => $room->id,
                'message' => "{$username} timed out",
                'type' => MessageType::System,
                'created_at' => now(),
            ]);
        }

        $hostExists = $room->host_id !== null
            && Player::query()->whereKey($room->host_id)->where('room_id', $room->id)->exists();

        if (! $hostExists) {
            $newHost = Player::query()
                ->where('room_id', $room->id)
                ->orderBy('id')
                ->first();

            if ($newHost) {
                $newHost->update(['is_host' => true]);
                $room->update(['host_id' => $newHost->id]);

                Message::query()->create([
                    'room_id' => $room->id,
                    'message' => "{$newHost->username} is now host",
                    'type' => MessageType::System,
                    'created_at' => now(),
                ]);

                if ($newHost->id === $currentPlayerId) {
                    $isHost = true;
                }
            }
        }

        return $isHost;
    }

    private function startGame(Room $room): void
    {
        if (! in_array($room->status, [RoomStatus::Lobby, RoomStatus::Finished], true)) {
            return;
        }

        $minPlayers = max(1, min(6, Setting::getInt('min_players_to_start', 2)));
        $playerIds = Player::query()->where('room_id', $room->id)->pluck('id')->all();
        if (count($playerIds) < $minPlayers) {
            throw new RuntimeException("At least {$minPlayers} player(s) are required to start", 422);
        }

        shuffle($playerIds);

        foreach ($playerIds as $index => $pid) {
            Player::query()->whereKey($pid)->update([
                'turn_order' => $index,
                'score' => 0,
                'can_draw' => true,
            ]);
        }

        $room->update([
            'status' => RoomStatus::Playing,
            'current_round' => 1,
        ]);

        Round::query()->where('room_id', $room->id)->delete();

        $this->voiceService->clearRoomVoiceIfDisallowed($room->fresh() ?? $room);

        $this->startNextTurn($room);
    }

    private function selectWord(Room $room, int $playerId, int|string $wordChoice): void
    {
        $round = Round::query()->where('room_id', $room->id)->latest('id')->first();

        if (! $round || $round->drawer_id !== $playerId || $round->status !== RoundStatus::Choosing) {
            return;
        }

        $now = now();
        $choiceStr = trim((string) $wordChoice);

        if (str_starts_with($choiceStr, 'custom:')) {
            $idx = (int) substr($choiceStr, 7);
            $customOpts = $round->customWordOptionsList();
            if (! array_key_exists($idx, $customOpts) || $customOpts[$idx] === '') {
                throw new RuntimeException('Invalid word selection', 422);
            }

            $chosenText = $customOpts[$idx];
            $this->beginCountdownOrDrawing($room, $round, null, $chosenText, $now);

            $this->recordRoomUsedCustomWord($room, $chosenText);

            return;
        }

        $wordId = (int) $choiceStr;
        $optionIds = $round->wordOptionIds();
        if (empty($optionIds) || ! in_array($wordId, $optionIds, true)) {
            throw new RuntimeException('Invalid word selection', 422);
        }

        $this->beginCountdownOrDrawing($room, $round, $wordId, null, $now);

        $this->recordRoomUsedWord($room, $wordId);
    }

    private function beginCountdownOrDrawing(Room $room, Round $round, ?int $wordId, ?string $customWord, CarbonInterface $now): void
    {
        $countdownSeconds = max(0, min(15, Setting::getInt('countdown_duration', 3)));
        $duration = $room->round_duration ?: max(10, Setting::getInt('default_round_duration', 60));

        if ($countdownSeconds === 0) {
            $round->update([
                'word_id' => $wordId,
                'custom_word' => $customWord,
                'status' => RoundStatus::Drawing,
                'start_time' => $now,
                'end_time' => $now->copy()->addSeconds($duration),
            ]);

            return;
        }

        $round->update([
            'word_id' => $wordId,
            'custom_word' => $customWord,
            'status' => RoundStatus::Countdown,
            'start_time' => $now,
            'end_time' => $now->copy()->addSeconds($countdownSeconds),
        ]);
    }

    private function advanceStateMachine(Room $room): void
    {
        $round = Round::query()->where('room_id', $room->id)->latest('id')->first();
        if (! $round || $round->status === RoundStatus::GameOver) {
            return;
        }

        $now = now();
        $nowTimestamp = $now->getTimestamp();
        $endTimestamp = $round->end_time?->getTimestamp() ?? 0;
        $startTimestamp = $round->start_time?->getTimestamp() ?? 0;
        $timeLeft = $endTimestamp - $nowTimestamp;
        $elapsed = $nowTimestamp - $startTimestamp;

        $timeoutSeconds = max(15, Setting::getInt('player_timeout_seconds', 90));

        // Drawer disconnect tolerance
        if ($round->status !== RoundStatus::Ended) {
            $drawerActive = $round->drawer_id !== null
                && Player::query()
                    ->whereKey($round->drawer_id)
                    ->where('last_active', '>', $now->copy()->subSeconds($timeoutSeconds))
                    ->exists();

            if (! $drawerActive) {
                $round->update([
                    'status' => RoundStatus::Ended,
                    'start_time' => $now,
                    'end_time' => $now->copy()->addSeconds(5),
                ]);

                return;
            }
        }

        if ($round->status === RoundStatus::Choosing && $timeLeft <= 0) {
            $options = $round->wordOptionIds();
            $customOpts = $round->customWordOptionsList();
            $candidates = [];
            foreach ($options as $optId) {
                $candidates[] = ['type' => 'db', 'val' => $optId];
            }
            foreach ($customOpts as $customText) {
                $candidates[] = ['type' => 'custom', 'val' => $customText];
            }

            if (empty($candidates)) {
                $fallback = $this->pickWordOptions($room, 1);
                if (! empty($fallback)) {
                    $candidates[] = ['type' => 'db', 'val' => $fallback[0]];
                }
            }

            $picked = ! empty($candidates) ? $candidates[array_rand($candidates)] : null;
            if ($picked && $picked['type'] === 'custom') {
                $this->beginCountdownOrDrawing($room, $round, null, (string) $picked['val'], $now);
                $this->recordRoomUsedCustomWord($room, (string) $picked['val']);
            } else {
                $chosenWordId = $picked ? (int) $picked['val'] : null;
                $this->beginCountdownOrDrawing($room, $round, $chosenWordId, null, $now);
                $this->recordRoomUsedWord($room, $chosenWordId);
            }

            return;
        }

        if ($round->status === RoundStatus::Countdown && $timeLeft <= 0) {
            $duration = $room->round_duration ?: 60;
            $round->update([
                'status' => RoundStatus::Drawing,
                'start_time' => $now,
                'end_time' => $now->copy()->addSeconds($duration),
            ]);

            return;
        }

        if ($round->status === RoundStatus::Drawing) {
            $this->processDrawingHints($room, $round, $elapsed);

            $drawerId = (int) $round->drawer_id;
            $drawerBonus = max(0, Setting::getInt('drawer_bonus_per_guess', 15));
            $endDuration = max(3, Setting::getInt('round_end_duration', 8));

            if ($timeLeft <= 0) {
                $guesses = $this->countRoundGuesses($round->id);
                if ($guesses > 0 && $drawerId > 0 && $drawerBonus > 0) {
                    Player::query()->whereKey($drawerId)->increment('score', $guesses * $drawerBonus);
                }

                $round->update([
                    'status' => RoundStatus::Ended,
                    'start_time' => $now,
                    'end_time' => $now->copy()->addSeconds($endDuration),
                ]);

                return;
            }

            $guesserWindowSeconds = max(10, Setting::getInt('active_guesser_window_seconds', 35));
            $activeGuessers = Player::query()
                ->where('room_id', $room->id)
                ->where('id', '!=', $drawerId)
                ->where('last_active', '>', $now->copy()->subSeconds($guesserWindowSeconds))
                ->count();

            $guessedCount = $this->countRoundGuesses($round->id);

            if ($activeGuessers > 0 && $guessedCount >= $activeGuessers) {
                if ($drawerId > 0 && $drawerBonus > 0) {
                    Player::query()->whereKey($drawerId)->increment('score', $guessedCount * $drawerBonus);
                }

                $round->update([
                    'status' => RoundStatus::Ended,
                    'start_time' => $now,
                    'end_time' => $now->copy()->addSeconds($endDuration),
                ]);
            }

            return;
        }

        if ($round->status === RoundStatus::Ended && $timeLeft <= 0) {
            $this->startNextTurn($room);
        }
    }

    private function processDrawingHints(Room $room, Round $round, int $elapsed): void
    {
        if ((! $round->word_id && empty($round->custom_word)) || ! Setting::getBool('hints_enabled', true)) {
            return;
        }

        $totalDuration = $room->round_duration ?: 60;
        $hints = $round->hintIndices();
        $firstPct = max(10, min(90, Setting::getInt('first_hint_percent', 50)));
        $secondPct = max($firstPct + 5, min(95, Setting::getInt('second_hint_percent', 75)));
        $thresholds = [$firstPct / 100, $secondPct / 100];

        $wordText = null;

        foreach ($thresholds as $idx => $threshold) {
            if ($elapsed >= ($totalDuration * $threshold) && count($hints) < ($idx + 1)) {
                $round->loadMissing('word');
                $wordText ??= $round->secretWordText();
                if ($wordText === '') {
                    break;
                }

                $availableIndices = [];
                $len = mb_strlen($wordText);
                for ($i = 0; $i < $len; $i++) {
                    if (mb_substr($wordText, $i, 1) !== ' ' && ! in_array($i, $hints, true)) {
                        $availableIndices[] = $i;
                    }
                }

                if (! empty($availableIndices)) {
                    $hints[] = $availableIndices[array_rand($availableIndices)];
                    $round->update(['hints_mask' => implode(',', $hints)]);
                }
            }
        }
    }

    private function countRoundGuesses(int $roundId): int
    {
        return (int) Message::query()
            ->where('round_id', $roundId)
            ->where('type', MessageType::Guess)
            ->distinct('player_id')
            ->count('player_id');
    }

    private function startNextTurn(Room $room): void
    {
        $players = Player::query()
            ->where('room_id', $room->id)
            ->orderBy('turn_order')
            ->orderBy('id')
            ->get(['id', 'turn_order', 'can_draw']);

        if ($players->isEmpty()) {
            return;
        }

        $eligibleDrawers = $players
            ->filter(static fn (Player $p): bool => $p->can_draw !== false)
            ->values();

        if ($eligibleDrawers->isEmpty()) {
            $eligibleDrawers = $players;
        }

        $lastRound = Round::query()
            ->where('room_id', $room->id)
            ->where('status', '!=', RoundStatus::GameOver)
            ->latest('id')
            ->first();

        $nextDrawer = $eligibleDrawers->first();
        $nextRoundNumber = 1;

        if ($lastRound) {
            $lastOrder = $lastRound->drawer_turn_order;
            if ($lastOrder === null && $lastRound->drawer_id) {
                $lastOrder = Player::query()->whereKey($lastRound->drawer_id)->value('turn_order');
            }

            $nextPlayer = $lastOrder !== null
                ? $eligibleDrawers->first(static fn (Player $p): bool => $p->turn_order > $lastOrder)
                : null;

            if ($nextPlayer) {
                $nextDrawer = $nextPlayer;
                $nextRoundNumber = max(1, (int) $lastRound->round_number);
            } else {
                $nextDrawer = $eligibleDrawers->first();
                $nextRoundNumber = ((int) $lastRound->round_number) + 1;
            }
        }

        if ($nextRoundNumber > $room->max_rounds) {
            $room->update(['status' => RoomStatus::Finished]);

            $resultsDuration = max(5, min(180, Setting::getInt('results_countdown_seconds', 15)));
            $now = now();

            Round::query()->create([
                'room_id' => $room->id,
                'round_number' => 0,
                'status' => RoundStatus::GameOver,
                'start_time' => $now,
                'end_time' => $now->copy()->addSeconds($resultsDuration),
            ]);

            $this->voiceService->clearRoomVoiceIfDisallowed($room->fresh() ?? $room);

            return;
        }

        $room->update(['current_round' => $nextRoundNumber]);

        $wordOptionsCount = max(1, min(6, Setting::getInt('word_options_count', 3)));
        $choosingDuration = max(5, Setting::getInt('choosing_duration', 15));
        $choices = $this->pickWordChoices($room, $wordOptionsCount);
        $now = now();

        Round::query()->create([
            'room_id' => $room->id,
            'round_number' => $nextRoundNumber,
            'drawer_id' => $nextDrawer->id,
            'drawer_turn_order' => $nextDrawer->turn_order,
            'status' => RoundStatus::Choosing,
            'word_options' => implode(',', $choices['word_ids']),
            'custom_word_options' => $choices['custom_words'],
            'start_time' => $now,
            'end_time' => $now->copy()->addSeconds($choosingDuration),
        ]);
    }

    /**
     * Admin moderation: force start a room from lobby or finished state.
     */
    public function forceStartGame(Room $room): void
    {
        DB::transaction(function () use ($room): void {
            $locked = Room::query()->whereKey($room->id)->lockForUpdate()->firstOrFail();
            $this->startGame($locked);
        });
    }

    /**
     * Admin moderation: skip current turn and advance cleanly to next turn/game over.
     */
    public function forceNextTurn(Room $room): void
    {
        DB::transaction(function () use ($room): void {
            $locked = Room::query()->whereKey($room->id)->lockForUpdate()->firstOrFail();
            if ($locked->status === RoomStatus::Playing) {
                $this->startNextTurn($locked);
            }
        });
    }

    /**
     * Admin moderation: immediately end an active match and show podium results.
     */
    public function forceEndGame(Room $room): void
    {
        DB::transaction(function () use ($room): void {
            $locked = Room::query()->whereKey($room->id)->lockForUpdate()->firstOrFail();
            $locked->update(['status' => RoomStatus::Finished]);

            $resultsDuration = max(5, min(180, Setting::getInt('results_countdown_seconds', 15)));
            $now = now();

            Round::query()->create([
                'room_id' => $locked->id,
                'round_number' => 0,
                'status' => RoundStatus::GameOver,
                'start_time' => $now,
                'end_time' => $now->copy()->addSeconds($resultsDuration),
            ]);

            $this->voiceService->clearRoomVoiceIfDisallowed($locked->fresh() ?? $locked);
        });
    }

    /**
     * Admin moderation: reset a room back to lobby and zero player scores.
     */
    public function resetRoomToLobby(Room $room): void
    {
        DB::transaction(function () use ($room): void {
            $locked = Room::query()->whereKey($room->id)->lockForUpdate()->firstOrFail();
            Player::query()->where('room_id', $locked->id)->update(['score' => 0]);
            Round::query()->where('room_id', $locked->id)->delete();
            $locked->update([
                'status' => RoomStatus::Lobby,
                'current_round' => 1,
                'used_word_ids' => [],
                'used_custom_words' => [],
            ]);

            $this->voiceService->clearRoomVoiceIfDisallowed($locked->fresh() ?? $locked);

            Message::query()->create([
                'room_id' => $locked->id,
                'message' => 'Room reset to lobby by administrator',
                'type' => MessageType::System,
                'created_at' => now(),
            ]);
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function buildPayload(int $roomId, int $playerId): array
    {
        $room = Room::query()->findOrFail($roomId);
        $round = Round::query()
            ->with('word')
            ->where('room_id', $roomId)
            ->latest('id')
            ->first();

        $muteDrawer = Setting::getBool('voice_mute_drawer', true);
        $drawerLocked = $muteDrawer
            && $round
            && in_array($round->status, [RoundStatus::Countdown, RoundStatus::Drawing], true);

        $players = Player::query()
            ->where('room_id', $roomId)
            ->orderByDesc('score')
            ->get(['id', 'username', 'avatar', 'score', 'is_host', 'can_draw', 'voice_joined', 'voice_muted'])
            ->map(static fn (Player $p): array => [
                'id' => $p->id,
                'username' => $p->username,
                'avatar' => $p->avatar,
                'score' => $p->score,
                'is_host' => $p->is_host,
                'can_draw' => $p->can_draw !== false,
                'is_me' => $p->id === $playerId,
                'voice_joined' => (bool) $p->voice_joined,
                'voice_muted' => (bool) $p->voice_muted,
                'voice_effective_muted' => (bool) $p->voice_muted || ($drawerLocked && (int) $round?->drawer_id === $p->id),
            ])
            ->values()
            ->all();

        $currentRound = [];
        if ($round) {
            $timeLeft = $round->end_time
                ? max(0, $round->end_time->getTimestamp() - time())
                : 0;

            $currentRound = [
                'id' => $round->id,
                'status' => $round->status->value,
                'drawer_id' => (int) $round->drawer_id,
                'time_left' => $timeLeft,
                'end_timestamp_ms' => $round->end_time ? ($round->end_time->getTimestamp() * 1000) : null,
                'auto_return' => $round->status === RoundStatus::GameOver
                    && $round->end_time !== null
                    && $round->end_time->getTimestamp() <= time(),
                'round_number' => $round->round_number,
            ];

            $word = $round->secretWordText();
            if ($word !== '') {
                if ($playerId === (int) $round->drawer_id || $round->status === RoundStatus::Ended) {
                    $currentRound['word'] = $word;
                } else {
                    $currentRound['word'] = $this->maskWord($word, $round->hintIndices());
                    $currentRound['word_len'] = mb_strlen(str_replace(' ', '', $word));
                }
            } else {
                $currentRound['word_len'] = 0;
            }

            if ($round->status === RoundStatus::Choosing && (int) $round->drawer_id === $playerId) {
                $combinedOptions = [];
                $customOpts = $round->customWordOptionsList();
                foreach ($customOpts as $idx => $customText) {
                    $combinedOptions[] = [
                        'id' => 'custom:'.$idx,
                        'word' => $customText,
                        'difficulty' => 'custom',
                        'category' => 'custom',
                    ];
                }

                $optionIds = $round->wordOptionIds();
                if (! empty($optionIds)) {
                    $wordsById = Word::query()
                        ->whereIn('id', $optionIds)
                        ->get(['id', 'word', 'difficulty', 'category'])
                        ->keyBy('id');

                    foreach ($optionIds as $id) {
                        $w = $wordsById->get($id);
                        if ($w) {
                            $combinedOptions[] = [
                                'id' => $w->id,
                                'word' => $w->word,
                                'difficulty' => $w->difficulty->value,
                                'category' => $w->category ?? 'general',
                            ];
                        }
                    }
                }

                $currentRound['options'] = $combinedOptions;
            }
        }

        $isMatchComplete = $room->status === RoomStatus::Finished
            || ($round && $round->status === RoundStatus::GameOver);

        return [
            'room' => [
                'id' => $room->id,
                'room_code' => $room->room_code,
                'room_name' => $room->room_name,
                'is_public' => (bool) $room->is_public,
                'host_id' => $room->host_id,
                'current_round' => $room->current_round,
                'max_rounds' => $room->max_rounds,
                'round_duration' => $room->round_duration,
                'max_players' => $room->max_players,
                'word_difficulty' => ($room->word_difficulty ?? RoomDifficulty::Mixed)->value,
                'word_category' => $room->word_category ?: 'all',
                'has_custom_words' => ! empty($room->customWordList()),
                'status' => $room->status->value,
                'voice_enabled' => $room->voice_enabled !== false,
                'allow_midgame_join' => $room->allow_midgame_join !== false,
                'created_at' => $room->created_at?->toDateTimeString(),
            ],
            'players' => $players,
            'round' => $currentRound,
            'me' => $playerId,
            'server_time_ms' => (int) round(microtime(true) * 1000),
            'timings' => [
                'choosing_duration' => max(5, Setting::getInt('choosing_duration', 15)),
                'countdown_duration' => max(0, min(15, Setting::getInt('countdown_duration', 3))),
                'round_end_duration' => max(3, Setting::getInt('round_end_duration', 8)),
                'countdown_warning_seconds' => max(0, min(30, Setting::getInt('countdown_warning_seconds', 10))),
                'results_countdown_seconds' => max(5, min(180, Setting::getInt('results_countdown_seconds', 15))),
            ],
            'features' => array_merge(Setting::liveFeatureConfig(), [
                'voice_chat_enabled' => Setting::isVoiceChatEnabled() && $room->voice_enabled !== false,
                'voice_chat_scope' => $room->voice_enabled === false ? 'disabled' : Setting::effectiveVoiceChatScope(),
                'voice_allowed_now' => Setting::isVoiceChatAllowedForRoom($room),
                'midgame_join_allowed_now' => Setting::evaluateMidgameJoin($room)['allowed'],
            ]),
            'gallery' => $isMatchComplete ? $this->buildGalleryPayload($roomId) : [],
        ];
    }

    /**
     * Collect completed turn sketches for the Match Art Gallery on the Results Screen.
     *
     * @return array<int, array<string, mixed>>
     */
    private function buildGalleryPayload(int $roomId): array
    {
        return Round::query()
            ->where('room_id', $roomId)
            ->where('round_number', '>', 0)
            ->where('status', '!=', RoundStatus::GameOver)
            ->with([
                'drawer:id,username,avatar',
                'word:id,word',
                'strokes' => static fn ($q) => $q->orderBy('id'),
            ])
            ->orderBy('round_number')
            ->orderBy('id')
            ->get()
            ->filter(static fn (Round $r): bool => $r->strokes->isNotEmpty())
            ->map(static fn (Round $r): array => [
                'round_id' => $r->id,
                'round_number' => (int) $r->round_number,
                'word' => $r->secretWordText() ?: 'Free Sketch',
                'drawer_username' => $r->drawer?->username ?? 'Artist',
                'drawer_avatar' => $r->drawer?->avatar ?? '🎨',
                'strokes' => $r->strokes->map(static fn ($s): array => [
                    'id' => $s->id,
                    'color' => $s->color,
                    'size' => (int) $s->size,
                    'points' => $s->points ?? [],
                    'is_start' => (bool) $s->is_start,
                ])->all(),
            ])
            ->values()
            ->all();
    }

    /**
     * @param  array<int, int>  $hints
     */
    private function maskWord(string $word, array $hints): string
    {
        $masked = '';
        $length = mb_strlen($word);

        for ($i = 0; $i < $length; $i++) {
            $char = mb_substr($word, $i, 1);
            if ($char === ' ') {
                $masked .= '   ';
            } elseif (in_array($i, $hints, true)) {
                $masked .= $char;
            } else {
                $masked .= '_';
            }
        }

        return trim($masked);
    }

    private function recordRoomUsedWord(Room $room, ?int $wordId): void
    {
        if (! $wordId || $wordId <= 0) {
            return;
        }

        $used = array_values(array_filter(
            $room->usedWordIds(),
            static fn (int $id): bool => $id !== $wordId,
        ));
        $used[] = $wordId;

        $room->update(['used_word_ids' => $used]);
    }

    private function recordRoomUsedCustomWord(Room $room, string $wordText): void
    {
        $clean = trim($wordText);
        if ($clean === '') {
            return;
        }

        $used = array_values(array_filter(
            $room->usedCustomWordList(),
            static fn (string $w): bool => mb_strtolower($w) !== mb_strtolower($clean),
        ));
        $used[] = $clean;

        $room->update(['used_custom_words' => $used]);
    }

    /**
     * Collect played and previously offered word IDs/custom words for a room so turns do not repeat words.
     *
     * @return array{played: array<int, int>, offered: array<int, int>, custom_offered: array<int, string>}
     */
    private function gatherRoomWordHistory(Room $room): array
    {
        $played = $room->usedWordIds();
        $offered = [];
        $customOffered = $room->usedCustomWordList();

        $rounds = Round::query()
            ->where('room_id', $room->id)
            ->orderBy('id')
            ->get(['word_id', 'custom_word', 'word_options', 'custom_word_options']);

        foreach ($rounds as $round) {
            if ($round->word_id && ! in_array((int) $round->word_id, $played, true)) {
                $played[] = (int) $round->word_id;
            }
            foreach ($round->wordOptionIds() as $optId) {
                if (! in_array($optId, $offered, true)) {
                    $offered[] = $optId;
                }
            }
            if ($round->custom_word) {
                $customOffered[] = $round->custom_word;
            }
            foreach ($round->customWordOptionsList() as $cOpt) {
                $customOffered[] = $cOpt;
            }
        }

        return [
            'played' => $played,
            'offered' => $offered,
            'custom_offered' => array_values(array_unique($customOffered)),
        ];
    }

    /**
     * Combine host custom words and dictionary words (filtered by category & difficulty) without repeating.
     *
     * @return array{word_ids: array<int, int>, custom_words: array<int, string>}
     */
    private function pickWordChoices(Room $room, int $limit): array
    {
        $customPool = $room->customWordList();
        $chosenCustom = [];

        if (! empty($customPool)) {
            $usedCustom = array_map('mb_strtolower', $room->usedCustomWordList());
            $history = $this->gatherRoomWordHistory($room);
            $seenCustom = array_map('mb_strtolower', $history['custom_offered']);

            $fresh = array_values(array_filter(
                $customPool,
                static fn (string $w): bool => ! in_array(mb_strtolower($w), $seenCustom, true),
            ));
            shuffle($fresh);

            foreach ($fresh as $item) {
                if (count($chosenCustom) >= $limit) {
                    break;
                }
                $chosenCustom[] = $item;
            }

            if (count($chosenCustom) < $limit) {
                $unplayed = array_values(array_filter(
                    $customPool,
                    static fn (string $w): bool => ! in_array(mb_strtolower($w), $usedCustom, true)
                        && ! in_array($w, $chosenCustom, true),
                ));
                shuffle($unplayed);
                foreach ($unplayed as $item) {
                    if (count($chosenCustom) >= $limit) {
                        break;
                    }
                    $chosenCustom[] = $item;
                }
            }
        }

        $remaining = max(0, $limit - count($chosenCustom));
        $wordIds = $remaining > 0 ? $this->pickWordOptions($room, $remaining) : [];

        return [
            'word_ids' => $wordIds,
            'custom_words' => $chosenCustom,
        ];
    }

    /**
     * Pick random word IDs from an optional difficulty & category bucket while excluding given IDs.
     *
     * @param  array<int, int>  $excludeIds
     * @return array<int, int>
     */
    private function pickFromBucket(?string $difficulty, int $limit, array $excludeIds, ?string $category = null): array
    {
        if ($limit <= 0) {
            return [];
        }

        $query = Word::query();
        if ($difficulty !== null) {
            $query->where('difficulty', $difficulty);
        }
        if ($category !== null && $category !== 'all') {
            $query->where('category', $category);
        }
        if (! empty($excludeIds)) {
            $query->whereNotIn('id', $excludeIds);
        }

        return $query->inRandomOrder()->limit($limit)->pluck('id')->all();
    }

    /**
     * Build a non-repeating, well-balanced list of word options for the room's difficulty and category setting.
     *
     * @return array<int, int>
     */
    private function pickWordOptions(Room $room, int $limit): array
    {
        $difficulty = $room->word_difficulty ?? RoomDifficulty::Mixed;
        $category = $room->word_category && $room->word_category !== 'all' ? $room->word_category : null;
        $history = $this->gatherRoomWordHistory($room);
        $played = $history['played'];
        $offered = $history['offered'];
        $seenOrPlayed = array_values(array_unique(array_merge($played, $offered)));

        if ($difficulty !== RoomDifficulty::Mixed) {
            return $this->pickSingleDifficultyOptions($difficulty->value, $limit, $played, $seenOrPlayed, $category);
        }

        $baseTiers = ['easy', 'medium', 'hard'];
        if ($limit < 3) {
            shuffle($baseTiers);
            $targetTiers = array_slice($baseTiers, 0, $limit);
        } else {
            $targetTiers = $baseTiers;
            while (count($targetTiers) < $limit) {
                $targetTiers[] = $baseTiers[array_rand($baseTiers)];
            }
        }

        $slots = [];

        // 1. Fresh unseen + unplayed word matching each target difficulty slot (+ requested category if set)
        foreach ($targetTiers as $idx => $tier) {
            $found = $this->pickFromBucket($tier, 1, array_merge($seenOrPlayed, array_values($slots)), $category);
            if (! empty($found)) {
                $slots[$idx] = $found[0];
            }
        }

        // 1b. Any difficulty in requested category before crossing categories
        if ($category !== null) {
            foreach ($targetTiers as $idx => $tier) {
                if (isset($slots[$idx])) {
                    continue;
                }
                $found = $this->pickFromBucket(null, 1, array_merge($seenOrPlayed, array_values($slots)), $category);
                if (! empty($found)) {
                    $slots[$idx] = $found[0];
                }
            }
        }

        // 2. Unplayed word in target tier across all categories (allowing previously skipped options)
        foreach ($targetTiers as $idx => $tier) {
            if (isset($slots[$idx])) {
                continue;
            }
            $found = $this->pickFromBucket($tier, 1, array_merge($played, array_values($slots)));
            if (! empty($found)) {
                $slots[$idx] = $found[0];
            }
        }

        // 3. Cross-tier unplayed fallback (unseen first, then skipped)
        foreach ($targetTiers as $idx => $tier) {
            if (isset($slots[$idx])) {
                continue;
            }
            $current = array_values($slots);
            $found = $this->pickFromBucket(null, 1, array_merge($seenOrPlayed, $current));
            if (empty($found)) {
                $found = $this->pickFromBucket(null, 1, array_merge($played, $current));
            }
            if (! empty($found)) {
                $slots[$idx] = $found[0];
            }
        }

        // 4. Full dictionary exhaustion fallback: cycle oldest played words first (LRU)
        if (count($slots) < $limit && ! empty($played)) {
            $existingIds = Word::query()->whereIn('id', $played)->pluck('id')->all();
            foreach ($played as $candidateId) {
                if (count($slots) >= $limit) {
                    break;
                }
                if (in_array($candidateId, $existingIds, true) && ! in_array($candidateId, $slots, true)) {
                    $slots[] = $candidateId;
                }
            }
        }

        ksort($slots);

        return array_values($slots);
    }

    /**
     * Pick non-repeating options within a single requested difficulty tier.
     *
     * @param  array<int, int>  $played
     * @param  array<int, int>  $seenOrPlayed
     * @return array<int, int>
     */
    private function pickSingleDifficultyOptions(string $difficultyValue, int $limit, array $played, array $seenOrPlayed, ?string $category = null): array
    {
        // 1. Fresh unseen + unplayed words in target difficulty (+ category if specified)
        $picked = $this->pickFromBucket($difficultyValue, $limit, $seenOrPlayed, $category);

        // 1b. Widen across categories in same difficulty if category had too few entries
        if ($category !== null && count($picked) < $limit) {
            $more = $this->pickFromBucket($difficultyValue, $limit - count($picked), array_merge($seenOrPlayed, $picked));
            $picked = array_merge($picked, $more);
        }

        // 2. Unplayed words in target difficulty (even if previously offered)
        if (count($picked) < $limit) {
            $extra = $this->pickFromBucket($difficultyValue, $limit - count($picked), array_merge($played, $picked));
            $picked = array_merge($picked, $extra);
        }

        // 3. Least-recently-played words in target difficulty if pool is exhausted
        if (count($picked) < $limit && ! empty($played)) {
            $matchingPlayedIds = Word::query()
                ->where('difficulty', $difficultyValue)
                ->whereIn('id', $played)
                ->pluck('id')
                ->all();

            foreach ($played as $candidateId) {
                if (count($picked) >= $limit) {
                    break;
                }
                if (in_array($candidateId, $matchingPlayedIds, true) && ! in_array($candidateId, $picked, true)) {
                    $picked[] = $candidateId;
                }
            }
        }

        // 4. Only if DB literally has zero words of this difficulty, fall back across all difficulties
        if (empty($picked)) {
            $picked = $this->pickFromBucket(null, $limit, $seenOrPlayed);
            if (count($picked) < $limit) {
                $extra = $this->pickFromBucket(null, $limit - count($picked), array_merge($played, $picked));
                $picked = array_merge($picked, $extra);
            }
        }

        return array_values($picked);
    }
}
