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
    public function sendMessage(Player $player, string $rawMessage): void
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

        if ($isActiveDrawing) {
            if (strcasecmp($message, $currentWord) === 0) {
                $this->handleCorrectGuess($player, $round);

                return;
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
                        Message::query()->create([
                            'room_id' => $player->room_id,
                            'round_id' => $round->id,
                            'player_id' => $player->id,
                            'message' => 'is so close!',
                            'type' => MessageType::System,
                            'created_at' => now(),
                        ]);
                    }
                }
            }
        }

        $safeMessage = mb_substr(Setting::maskBlockedTerms($message), 0, 255);

        Message::query()->create([
            'room_id' => $player->room_id,
            'round_id' => $round?->id,
            'player_id' => $player->id,
            'message' => $safeMessage,
            'type' => MessageType::Chat,
            'created_at' => now(),
        ]);
    }

    public function sendReaction(Player $player, string $emoji): void
    {
        if (! Setting::getBool('reactions_enabled', true)) {
            throw new RuntimeException('Reactions are currently disabled', 403);
        }

        $round = Round::query()->where('room_id', $player->room_id)->latest('id')->first();

        Message::query()->create([
            'room_id' => $player->room_id,
            'round_id' => $round?->id,
            'player_id' => $player->id,
            'message' => mb_substr($emoji, 0, 16),
            'type' => MessageType::Reaction,
            'created_at' => now(),
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function fetchMessages(Player $player, int $lastId): array
    {
        return Message::query()
            ->with('player:id,username')
            ->where('room_id', $player->room_id)
            ->where('id', '>', $lastId)
            ->orderBy('id')
            ->get(['id', 'player_id', 'message', 'type', 'created_at'])
            ->map(static function (Message $m): array {
                $type = $m->type->value;
                $isSystem = in_array($m->type, [MessageType::Guess, MessageType::System], true);

                return [
                    'id' => $m->id,
                    'player_id' => $m->player_id,
                    'username' => $m->player?->username ?? 'System',
                    'message' => $m->type === MessageType::Guess
                        ? 'guessed the word correctly!'
                        : $m->message,
                    'type' => $type,
                    'is_system' => $isSystem,
                    'created_at' => $m->created_at?->toDateTimeString(),
                ];
            })
            ->all();
    }

    private function handleCorrectGuess(Player $player, Round $round): void
    {
        DB::transaction(function () use ($player, $round): void {
            $lockedRound = Round::query()->whereKey($round->id)->lockForUpdate()->first();
            if (
                ! $lockedRound
                || $lockedRound->status !== RoundStatus::Drawing
                || ($lockedRound->end_time && $lockedRound->end_time->isPast())
            ) {
                return;
            }

            $alreadyGuessed = Message::query()
                ->where('round_id', $lockedRound->id)
                ->where('player_id', $player->id)
                ->where('type', MessageType::Guess)
                ->exists();

            if ($alreadyGuessed) {
                return;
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

            Message::query()->create([
                'room_id' => $player->room_id,
                'round_id' => $lockedRound->id,
                'player_id' => $player->id,
                'message' => 'guessed the word correctly!',
                'type' => MessageType::Guess,
                'created_at' => now(),
            ]);
        });
    }
}
