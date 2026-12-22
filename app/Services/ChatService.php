<?php

namespace App\Services;

use App\Enums\MessageType;
use App\Enums\RoundStatus;
use App\Models\Message;
use App\Models\Player;
use App\Models\Room;
use App\Models\Round;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ChatService
{
    /**
     * Send a chat or guess message and return the serialized created events.
     *
     * @return list<array<string, mixed>>
     */
    public function sendMessage(Player $player, string $rawMessage, ?string $clientId = null): array
    {
        $message = mb_substr(trim($rawMessage), 0, 255);
        if ($message === '') {
            throw new RuntimeException('Empty message', 422);
        }

        $round = Round::query()
            ->with('word')
            ->where('room_id', $player->room_id)
            ->latest('id')
            ->first();

        if (
            $round
            && in_array($round->status, [RoundStatus::Countdown, RoundStatus::Drawing], true)
            && (int) $round->drawer_id === $player->id
        ) {
            throw new RuntimeException('Drawer cannot chat!', 403);
        }

        $currentWord = $round?->secretWordText() ?? '';
        $isActiveDrawing = $round
            && $round->status === RoundStatus::Drawing
            && $currentWord !== ''
            && (! $round->end_time || ! $round->end_time->isPast());

        $created = [];

        if ($isActiveDrawing) {
            if (strcasecmp($message, $currentWord) === 0) {
                return $this->handleCorrectGuess($player, $round, $clientId);
            }

            $lowerMessage = strtolower($message);
            $lowerWord = strtolower($currentWord);

            if (
                Setting::getBool('close_guess_hints_enabled', true)
                && strlen($lowerMessage) <= 255
                && strlen($lowerWord) <= 255
                && strlen($currentWord) > 3
            ) {
                $distance = levenshtein($lowerMessage, $lowerWord);
                if ($distance > 0 && $distance <= 2) {
                    $hintCooldown = max(2, Setting::getInt('close_guess_cooldown_seconds', 10));
                    $recentHint = Message::query()
                        ->where('room_id', $player->room_id)
                        ->where('player_id', $player->id)
                        ->where('message', 'is so close!')
                        ->where('created_at', '>', now()->subSeconds($hintCooldown))
                        ->exists();

                    if (! $recentHint) {
                        $hintMessage = Message::query()->create([
                            'room_id' => $player->room_id,
                            'round_id' => $round->id,
                            'player_id' => $player->id,
                            'message' => 'is so close!',
                            'type' => MessageType::System,
                            'created_at' => now(),
                        ]);
                        $created[] = $this->serializeMessage($hintMessage, $player);
                    }
                }
            }
        }

        $safeMessage = mb_substr(Setting::maskBlockedTerms($message), 0, 255);

        $chatMessage = Message::query()->create([
            'room_id' => $player->room_id,
            'round_id' => $round?->id,
            'player_id' => $player->id,
            'message' => $safeMessage,
            'type' => MessageType::Chat,
            'created_at' => now(),
        ]);

        $created[] = $this->serializeMessage($chatMessage, $player, $clientId);

        return $created;
    }

    /**
     * Record a reaction burst and return its serialized event payload.
     *
     * @return array<string, mixed>
     */
    public function sendReaction(Player $player, string $emoji): array
    {
        if (! Setting::getBool('reactions_enabled', true)) {
            throw new RuntimeException('Reactions are currently disabled', 403);
        }

        $round = Round::query()->where('room_id', $player->room_id)->latest('id')->first();

        $reaction = Message::query()->create([
            'room_id' => $player->room_id,
            'round_id' => $round?->id,
            'player_id' => $player->id,
            'message' => mb_substr($emoji, 0, 16),
            'type' => MessageType::Reaction,
            'created_at' => now(),
        ]);

        return $this->serializeMessage($reaction, $player);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function fetchMessages(Player $player, int $lastId): array
    {
        return Message::query()
            ->with('player:id,username,avatar')
            ->where('room_id', $player->room_id)
            ->where('id', '>', $lastId)
            ->orderBy('id')
            ->get(['id', 'player_id', 'message', 'type', 'created_at'])
            ->map(fn (Message $message): array => $this->serializeMessage($message))
            ->all();
    }

    /**
     * Serialize a message record into the standardized real-time payload.
     *
     * @return array<string, mixed>
     */
    private function serializeMessage(Message $message, ?Player $knownPlayer = null, ?string $clientId = null): array
    {
        $resolvedPlayer = $knownPlayer ?? $message->player;
        $isSystem = in_array($message->type, [MessageType::Guess, MessageType::System], true);

        $payload = [
            'id' => $message->id,
            'player_id' => $message->player_id,
            'username' => $resolvedPlayer?->username ?? 'System',
            'avatar' => $resolvedPlayer?->avatar,
            'message' => $message->type === MessageType::Guess
                ? 'guessed the word correctly!'
                : $message->message,
            'type' => $message->type->value,
            'is_system' => $isSystem,
            'created_at' => $message->created_at?->toDateTimeString(),
            'timestamp_ms' => $message->created_at?->getTimestampMs(),
        ];

        if ($clientId !== null && $clientId !== '') {
            $payload['client_id'] = $clientId;
        }

        return $payload;
    }

    /**
     * Award guess points inside a round transaction and return any serialized guess announcement.
     *
     * @return list<array<string, mixed>>
     */
    private function handleCorrectGuess(Player $player, Round $round, ?string $clientId = null): array
    {
        $guessMessage = DB::transaction(function () use ($player, $round): ?Message {
            $lockedRound = Round::query()->whereKey($round->id)->lockForUpdate()->first();
            if (
                ! $lockedRound
                || $lockedRound->status !== RoundStatus::Drawing
                || ($lockedRound->end_time && $lockedRound->end_time->isPast())
            ) {
                return null;
            }

            $alreadyGuessed = Message::query()
                ->where('round_id', $lockedRound->id)
                ->where('player_id', $player->id)
                ->where('type', MessageType::Guess)
                ->exists();

            if ($alreadyGuessed) {
                return null;
            }

            $rank = Message::query()
                ->where('round_id', $lockedRound->id)
                ->where('type', MessageType::Guess)
                ->count();

            $bonus = match ($rank) {
                0 => max(0, Setting::getInt('first_guess_bonus', 10)),
                1 => max(0, Setting::getInt('second_guess_bonus', 5)),
                2 => max(0, Setting::getInt('third_guess_bonus', 2)),
                default => 0,
            };

            $duration = (int) (Room::query()->whereKey($lockedRound->room_id)->value('round_duration') ?? 60);
            $duration = $duration > 0 ? $duration : 60;
            $elapsed = $lockedRound->start_time ? max(0, time() - $lockedRound->start_time->getTimestamp()) : 0;
            $timeLeft = max(0, $duration - $elapsed);
            $hintsCount = count($lockedRound->hintIndices());

            $baseScore = max(1, Setting::getInt('guess_base_score', 40));
            $minScore = max(1, Setting::getInt('guess_min_score', 5));
            $hintPenalty = max(0, Setting::getInt('hint_penalty', 5));

            $score = (int) ceil($baseScore * ($timeLeft / $duration)) + $bonus - ($hintsCount * $hintPenalty);
            $score = max($minScore, $score);

            Player::query()->whereKey($player->id)->increment('score', $score);

            return Message::query()->create([
                'room_id' => $player->room_id,
                'round_id' => $lockedRound->id,
                'player_id' => $player->id,
                'message' => 'guessed the word correctly!',
                'type' => MessageType::Guess,
                'created_at' => now(),
            ]);
        });

        if (! $guessMessage) {
            return [];
        }

        return [$this->serializeMessage($guessMessage, $player, $clientId)];
    }
}
