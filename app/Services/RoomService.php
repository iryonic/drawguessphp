<?php

namespace App\Services;

use App\Enums\MessageType;
use App\Enums\RoomDifficulty;
use App\Enums\RoomStatus;
use App\Models\Message;
use App\Models\Player;
use App\Models\Room;
use App\Models\Setting;
use App\Models\Word;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class RoomService
{
    /**
     * @param  array<int, string>|string  $customWords
     * @return array<string, mixed>
     */
    public function createRoom(
        string $username,
        string $avatar,
        int $maxRounds,
        int $roundDuration,
        int $maxPlayers = 8,
        string $wordDifficulty = 'mixed',
        bool $isPublic = false,
        ?string $roomName = null,
        string $wordCategory = 'all',
        string|array $customWords = '',
        bool $allowMidgameJoin = true,
    ): array {
        if (Setting::getBool('maintenance_mode', false)) {
            throw new RuntimeException(Setting::getString('maintenance_message', 'Maintenance in progress'), 503);
        }

        if (! Setting::getBool('allow_room_creation', true)) {
            throw new RuntimeException('Room creation is currently disabled by administrator', 403);
        }

        if ($isPublic && ! Setting::getBool('allow_public_rooms', true)) {
            throw new RuntimeException('Public room creation is currently disabled by administrator', 403);
        }

        if (Setting::containsBlockedTerm($username)) {
            throw new RuntimeException('Username contains restricted words', 422);
        }

        $cleanRoomName = mb_substr(trim((string) $roomName), 0, 60);
        if ($cleanRoomName !== '' && Setting::containsBlockedTerm($cleanRoomName)) {
            throw new RuntimeException('Room name contains restricted words', 422);
        }

        $maxRooms = Setting::getInt('max_rooms', 100);
        if ($maxRooms > 0 && Room::query()->count() >= $maxRooms) {
            throw new RuntimeException('Server room limit reached', 429);
        }

        $playersLimit = max(2, min(40, Setting::getInt('max_players_limit', 10)));
        $roundsLimit = max(1, min(30, Setting::getInt('max_rounds_limit', 20)));
        $maxPlayers = max(2, min($playersLimit, $maxPlayers));
        $maxRounds = max(1, min($roundsLimit, $maxRounds));
        $difficultyEnum = RoomDifficulty::tryFrom(strtolower(trim($wordDifficulty))) ?? RoomDifficulty::Mixed;
        $validCategories = array_merge(['all'], array_keys(Word::categories()));
        $cleanCategory = in_array($wordCategory, $validCategories, true) ? $wordCategory : 'all';
        $normalizedCustomWords = $this->normalizeCustomWords($customWords);
        $midgameJoinAllowed = Setting::getBool('allow_midgame_join', true) ? $allowMidgameJoin : true;

        return DB::transaction(function () use ($username, $avatar, $maxRounds, $roundDuration, $maxPlayers, $difficultyEnum, $isPublic, $cleanRoomName, $cleanCategory, $normalizedCustomWords, $midgameJoinAllowed): array {
            $roomCode = $this->generateUniqueRoomCode();

            $room = Room::query()->create([
                'room_code' => $roomCode,
                'status' => RoomStatus::Lobby,
                'is_public' => $isPublic,
                'allow_midgame_join' => $midgameJoinAllowed,
                'room_name' => $cleanRoomName !== '' ? $cleanRoomName : null,
                'current_round' => 1,
                'max_rounds' => $maxRounds,
                'round_duration' => $roundDuration,
                'max_players' => $maxPlayers,
                'word_difficulty' => $difficultyEnum,
                'word_category' => $cleanCategory,
                'custom_words' => $normalizedCustomWords,
                'used_word_ids' => [],
                'used_custom_words' => [],
                'created_at' => now(),
            ]);

            $token = bin2hex(random_bytes(16));

            $player = Player::query()->create([
                'room_id' => $room->id,
                'username' => $username,
                'avatar' => $avatar,
                'score' => 0,
                'is_host' => true,
                'turn_order' => 0,
                'last_active' => now(),
                'session_token' => $token,
            ]);

            $room->update(['host_id' => $player->id]);

            return [
                'id' => $player->id,
                'room_id' => $room->id,
                'room_code' => $room->room_code,
                'player_id' => $player->id,
                'username' => $player->username,
                'avatar' => $player->avatar,
                'is_host' => true,
                'token' => $token,
            ];
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function joinRoom(string $username, string $roomCode, string $avatar): array
    {
        if (Setting::getBool('maintenance_mode', false)) {
            throw new RuntimeException(Setting::getString('maintenance_message', 'Maintenance in progress'), 503);
        }

        if (Setting::containsBlockedTerm($username)) {
            throw new RuntimeException('Username contains restricted words', 422);
        }

        $normalizedCode = Str::upper(trim($roomCode));

        return DB::transaction(function () use ($username, $normalizedCode, $avatar): array {
            $room = Room::query()
                ->where('room_code', $normalizedCode)
                ->lockForUpdate()
                ->first();

            if (! $room) {
                throw new RuntimeException('Room not found', 404);
            }

            $joinCheck = Setting::evaluateMidgameJoin($room);
            if (! $joinCheck['allowed']) {
                throw new RuntimeException($joinCheck['reason'], 409);
            }

            $playerCount = Player::query()->where('room_id', $room->id)->count();
            $maxPlayers = $room->max_players > 0 ? $room->max_players : 8;
            if ($playerCount >= $maxPlayers) {
                throw new RuntimeException('Room is full', 409);
            }

            $conflict = Player::query()
                ->where('room_id', $room->id)
                ->where('username', $username)
                ->exists();

            if ($conflict) {
                throw new RuntimeException('Username taken in this room', 409);
            }

            $isMidgame = $room->status === RoomStatus::Playing;
            $startingScore = 0;
            $canDraw = true;
            $activeRoundId = null;

            if ($isMidgame) {
                $scoreMode = Setting::normalizeMidgameScoreMode(Setting::getString('midgame_initial_score_mode', 'zero'));
                $startingScore = match ($scoreMode) {
                    'min_player' => max(0, (int) (Player::query()->where('room_id', $room->id)->min('score') ?? 0)),
                    'half_avg' => max(0, (int) floor(((float) (Player::query()->where('room_id', $room->id)->avg('score') ?? 0)) * 0.5)),
                    default => 0,
                };
                $canDraw = Setting::getBool('midgame_allow_draw_turn', true);
                $activeRoundId = $room->latestRound()->value('id');
            }

            $maxOrder = (int) (Player::query()->where('room_id', $room->id)->max('turn_order') ?? -1);
            $token = bin2hex(random_bytes(16));

            $player = Player::query()->create([
                'room_id' => $room->id,
                'username' => $username,
                'avatar' => $avatar,
                'score' => $startingScore,
                'is_host' => false,
                'turn_order' => $maxOrder + 1,
                'can_draw' => $canDraw,
                'last_active' => now(),
                'session_token' => $token,
            ]);

            Message::query()->create([
                'room_id' => $room->id,
                'round_id' => $activeRoundId,
                'message' => $isMidgame ? "{$username} joined mid-game" : "{$username} joined the room",
                'type' => MessageType::System,
                'created_at' => now(),
            ]);

            return [
                'id' => $player->id,
                'room_id' => $room->id,
                'room_code' => $room->room_code,
                'player_id' => $player->id,
                'username' => $player->username,
                'avatar' => $player->avatar,
                'score' => $startingScore,
                'can_draw' => $canDraw,
                'joined_midgame' => $isMidgame,
                'is_host' => false,
                'token' => $token,
            ];
        });
    }

    /**
     * List active public lobby rooms that still have open slots.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listPublicRooms(): array
    {
        if (! Setting::getBool('allow_public_rooms', true)) {
            return [];
        }

        $categories = Word::categories();
        $includeMidgame = Setting::getBool('allow_midgame_join', true)
            && Setting::getBool('midgame_show_in_public_lobby', true)
            && Setting::normalizeMidgameVisibility(Setting::getString('midgame_join_visibility', 'all')) !== 'private_only';

        return Room::query()
            ->where('is_public', true)
            ->whereIn('status', $includeMidgame ? [RoomStatus::Lobby, RoomStatus::Playing] : [RoomStatus::Lobby])
            ->with('host:id,username,avatar')
            ->withCount('players')
            ->orderByDesc('players_count')
            ->orderByDesc('created_at')
            ->limit(25)
            ->get()
            ->filter(static function (Room $r): bool {
                if ($r->players_count <= 0 || $r->players_count >= max(2, $r->max_players)) {
                    return false;
                }

                return $r->status === RoomStatus::Lobby || Setting::canShowMidgameRoomInPublicList($r);
            })
            ->sortByDesc(static fn (Room $r): int => ($r->status === RoomStatus::Lobby ? 1000000 : 0) + ($r->players_count * 100))
            ->map(static function (Room $r) use ($categories): array {
                $hostName = $r->host?->username ?? 'Host';
                $cat = $r->word_category ?: 'all';

                return [
                    'room_code' => $r->room_code,
                    'room_name' => $r->room_name ?: "{$hostName}'s Room",
                    'status' => $r->status->value,
                    'is_playing' => $r->status === RoomStatus::Playing,
                    'current_round' => (int) $r->current_round,
                    'host_name' => $hostName,
                    'host_avatar' => $r->host?->avatar ?? '🎨',
                    'players_count' => (int) $r->players_count,
                    'max_players' => max(2, (int) $r->max_players),
                    'max_rounds' => (int) $r->max_rounds,
                    'round_duration' => (int) $r->round_duration,
                    'word_difficulty' => ($r->word_difficulty ?? RoomDifficulty::Mixed)->value,
                    'word_category' => $cat,
                    'word_category_label' => $cat === 'all' ? 'All Categories' : ($categories[$cat] ?? ucfirst($cat)),
                    'has_custom_words' => ! empty($r->customWordList()),
                    'created_ago' => $r->created_at?->diffForHumans() ?? 'just now',
                ];
            })
            ->values()
            ->all();
    }

    /**
     * Join an available public lobby or open in-progress room, or spin up a fresh public lobby when none await.
     *
     * @return array<string, mixed>
     */
    public function quickPlay(string $username, string $avatar): array
    {
        if (Setting::getBool('maintenance_mode', false)) {
            throw new RuntimeException(Setting::getString('maintenance_message', 'Maintenance in progress'), 503);
        }

        if (! Setting::getBool('allow_public_rooms', true)) {
            throw new RuntimeException('Public room matchmaking is currently disabled by administrator', 403);
        }

        if (Setting::containsBlockedTerm($username)) {
            throw new RuntimeException('Username contains restricted words', 422);
        }

        $includeMidgame = Setting::getBool('allow_midgame_join', true)
            && Setting::getBool('midgame_show_in_public_lobby', true)
            && Setting::normalizeMidgameVisibility(Setting::getString('midgame_join_visibility', 'all')) !== 'private_only';

        $candidates = Room::query()
            ->where('is_public', true)
            ->whereIn('status', $includeMidgame ? [RoomStatus::Lobby, RoomStatus::Playing] : [RoomStatus::Lobby])
            ->withCount('players')
            ->orderByDesc('players_count')
            ->orderBy('created_at')
            ->get()
            ->sortByDesc(static fn (Room $r): int => ($r->status === RoomStatus::Lobby ? 1000000 : 0) + ($r->players_count * 100));

        foreach ($candidates as $candidate) {
            if ($candidate->players_count <= 0 || $candidate->players_count >= max(2, $candidate->max_players)) {
                continue;
            }
            if ($candidate->status === RoomStatus::Playing && ! Setting::canShowMidgameRoomInPublicList($candidate)) {
                continue;
            }

            try {
                $joined = $this->joinRoom($username, $candidate->room_code, $avatar);
                $joined['matched_existing'] = true;

                return $joined;
            } catch (RuntimeException) {
                continue;
            }
        }

        $created = $this->createRoom(
            username: $username,
            avatar: $avatar,
            maxRounds: max(1, Setting::getInt('default_max_rounds', 3)),
            roundDuration: max(15, Setting::getInt('default_round_duration', 60)),
            maxPlayers: max(2, Setting::getInt('default_max_players', 8)),
            wordDifficulty: Setting::getString('default_word_difficulty', 'mixed'),
            isPublic: true,
            roomName: "{$username}'s Public Room",
        );
        $created['matched_existing'] = false;

        return $created;
    }

    public function leaveRoom(Player $player): void
    {
        $this->removePlayer($player, "{$player->username} left the room");
    }

    /**
     * Remove a player by admin moderation action and transfer host if needed.
     */
    public function kickPlayer(Player $player): void
    {
        $this->removePlayer($player, "{$player->username} was removed by admin");
    }

    /**
     * Remove a player kicked by the room host.
     */
    public function kickPlayerByHost(Player $player): void
    {
        $this->removePlayer($player, "{$player->username} was kicked by host");
    }

    /**
     * Transfer room host status cleanly to a specific player.
     */
    public function promoteToHost(Player $player): void
    {
        DB::transaction(function () use ($player): void {
            Player::query()
                ->where('room_id', $player->room_id)
                ->update(['is_host' => false]);

            $player->update(['is_host' => true]);
            Room::query()->whereKey($player->room_id)->update(['host_id' => $player->id]);

            Message::query()->create([
                'room_id' => $player->room_id,
                'message' => "{$player->username} is now host",
                'type' => MessageType::System,
                'created_at' => now(),
            ]);
        });
    }

    public function cleanupInactive(?int $playerMinutes = null, ?int $emptyRoomHours = null, ?int $oldRoomHours = null): void
    {
        $playerMinutes ??= max(1, Setting::getInt('cleanup_player_minutes', 30));
        $emptyRoomHours ??= max(1, Setting::getInt('cleanup_empty_room_hours', 1));
        $oldRoomHours ??= max(1, Setting::getInt('cleanup_old_room_hours', 24));

        Player::query()
            ->where('last_active', '<', now()->subMinutes($playerMinutes))
            ->delete();

        Room::query()
            ->whereDoesntHave('players')
            ->where('created_at', '<', now()->subHours($emptyRoomHours))
            ->delete();

        Room::query()
            ->where('created_at', '<', now()->subHours($oldRoomHours))
            ->delete();
    }

    private function removePlayer(Player $player, string $systemMessage): void
    {
        DB::transaction(function () use ($player, $systemMessage): void {
            $roomId = $player->room_id;
            $wasHost = $player->is_host;

            $player->delete();

            Message::query()->create([
                'room_id' => $roomId,
                'message' => $systemMessage,
                'type' => MessageType::System,
                'created_at' => now(),
            ]);

            if ($wasHost) {
                $nextHost = Player::query()
                    ->where('room_id', $roomId)
                    ->orderBy('id')
                    ->first();

                if ($nextHost) {
                    $nextHost->update(['is_host' => true]);
                    Room::query()->whereKey($roomId)->update(['host_id' => $nextHost->id]);

                    Message::query()->create([
                        'room_id' => $roomId,
                        'message' => "{$nextHost->username} is now host",
                        'type' => MessageType::System,
                        'created_at' => now(),
                    ]);
                }
            }
        });
    }

    private function generateUniqueRoomCode(): string
    {
        do {
            $code = Str::upper(Str::random(5));
        } while (Room::query()->where('room_code', $code)->exists());

        return $code;
    }

    /**
     * @param  array<int, string>|string  $raw
     * @return array<int, string>
     */
    private function normalizeCustomWords(string|array $raw): array
    {
        $parts = is_array($raw)
            ? $raw
            : (preg_split("/[\r\n,]+/", $raw) ?: []);

        $clean = [];
        $seen = [];

        foreach ($parts as $entry) {
            $word = trim(strip_tags((string) $entry));
            $word = preg_replace('/\s+/', ' ', $word) ?? $word;
            $word = mb_substr($word, 0, 50);
            if (mb_strlen($word) < 2) {
                continue;
            }
            if (Setting::containsBlockedTerm($word)) {
                continue;
            }
            $key = mb_strtolower($word);
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $clean[] = $word;
            if (count($clean) >= 60) {
                break;
            }
        }

        return $clean;
    }
}
