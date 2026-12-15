<?php

namespace App\Services;

use App\Enums\RoundStatus;
use App\Models\Player;
use App\Models\Room;
use App\Models\Round;
use App\Models\Setting;
use App\Models\VoiceSignal;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class VoiceService
{
    /**
     * Update a player's voice channel membership and mic mute status.
     *
     * @return array<string, mixed>
     */
    public function updateState(Player $player, ?bool $joined, ?bool $muted): array
    {
        return DB::transaction(function () use ($player, $joined, $muted): array {
            $room = Room::query()->whereKey($player->room_id)->lockForUpdate()->first();
            if (! $room) {
                throw new RuntimeException('Room not found', 404);
            }

            $freshPlayer = Player::query()->whereKey($player->id)->lockForUpdate()->firstOrFail();
            $allowedNow = Setting::isVoiceChatAllowedForRoom($room);

            if ($joined === true) {
                if (! $allowedNow) {
                    $freshPlayer->update(['voice_joined' => false]);
                    throw new RuntimeException($this->phaseDeniedMessage($room), 403);
                }

                $maxParticipants = max(2, min(40, Setting::getInt('voice_max_participants', 12)));
                $otherJoinedCount = Player::query()
                    ->where('room_id', $room->id)
                    ->where('id', '!=', $freshPlayer->id)
                    ->where('voice_joined', true)
                    ->count();

                if ($otherJoinedCount >= $maxParticipants) {
                    throw new RuntimeException("Audio chat room is full (max {$maxParticipants} speakers)", 409);
                }

                // Clear stale prior signals referencing this re-joining player cleanly
                VoiceSignal::query()
                    ->where('room_id', $room->id)
                    ->where(static function ($q) use ($freshPlayer): void {
                        $q->where('sender_id', $freshPlayer->id)
                            ->orWhere('target_id', $freshPlayer->id);
                    })
                    ->delete();

                $freshPlayer->update([
                    'voice_joined' => true,
                    'voice_muted' => $muted ?? (bool) $freshPlayer->voice_muted,
                    'voice_joined_at' => now(),
                    'last_active' => now(),
                ]);
            } elseif ($joined === false) {
                if ($freshPlayer->voice_joined) {
                    $peerIds = Player::query()
                        ->where('room_id', $room->id)
                        ->where('id', '!=', $freshPlayer->id)
                        ->where('voice_joined', true)
                        ->pluck('id')
                        ->all();

                    foreach ($peerIds as $peerId) {
                        VoiceSignal::query()->create([
                            'room_id' => $room->id,
                            'sender_id' => $freshPlayer->id,
                            'target_id' => (int) $peerId,
                            'signal_type' => 'bye',
                            'payload' => null,
                            'created_at' => now(),
                        ]);
                    }
                }

                $freshPlayer->update([
                    'voice_joined' => false,
                    'voice_muted' => $muted ?? false,
                    'last_active' => now(),
                ]);
            } elseif ($muted !== null) {
                if ($freshPlayer->voice_joined && ! $allowedNow) {
                    $freshPlayer->update(['voice_joined' => false]);
                    throw new RuntimeException($this->phaseDeniedMessage($room), 403);
                }

                $freshPlayer->update([
                    'voice_muted' => $muted,
                    'last_active' => now(),
                ]);
            }

            $freshPlayer->refresh();

            return [
                'player_id' => $freshPlayer->id,
                'voice_joined' => (bool) $freshPlayer->voice_joined,
                'voice_muted' => (bool) $freshPlayer->voice_muted,
                'voice_allowed_now' => $allowedNow,
                'voice_chat_enabled' => Setting::isVoiceChatEnabled() && $room->voice_enabled !== false,
                'voice_chat_scope' => $room->voice_enabled === false ? 'disabled' : Setting::effectiveVoiceChatScope(),
                'peers' => $this->activePeersPayload($room, $freshPlayer->id),
            ];
        });
    }

    /**
     * Exchange WebRTC signaling messages and retrieve active voice participants.
     *
     * @param  array<int, array{target_id: int|string, type: string, payload?: string|null}>  $outbound
     * @return array<string, mixed>
     */
    public function sync(Player $player, int $lastSignalId, array $outbound = []): array
    {
        return DB::transaction(function () use ($player, $lastSignalId, $outbound): array {
            $room = Room::query()->whereKey($player->room_id)->first();
            if (! $room) {
                throw new RuntimeException('Room not found', 404);
            }

            $freshPlayer = Player::query()->whereKey($player->id)->firstOrFail();

            if (! Setting::isVoiceChatAllowedForRoom($room)) {
                if ($freshPlayer->voice_joined) {
                    $freshPlayer->update(['voice_joined' => false]);
                }
                throw new RuntimeException($this->phaseDeniedMessage($room), 403);
            }

            if (! $freshPlayer->voice_joined) {
                throw new RuntimeException('Join audio chat before syncing voice signals', 403);
            }

            $freshPlayer->update(['last_active' => now()]);

            // Prune expired WebRTC handshake signals cleanly
            if (random_int(1, 20) === 1) {
                VoiceSignal::query()->where('created_at', '<', now()->subMinutes(2))->delete();
            }

            $activePeerIds = Player::query()
                ->where('room_id', $room->id)
                ->where('id', '!=', $freshPlayer->id)
                ->where('voice_joined', true)
                ->pluck('id')
                ->map(static fn ($id): int => (int) $id)
                ->all();

            if (! empty($outbound) && ! empty($activePeerIds)) {
                $now = now();
                foreach ($outbound as $sig) {
                    $targetId = (int) ($sig['target_id'] ?? 0);
                    if (! in_array($targetId, $activePeerIds, true)) {
                        continue;
                    }

                    VoiceSignal::query()->create([
                        'room_id' => $room->id,
                        'sender_id' => $freshPlayer->id,
                        'target_id' => $targetId,
                        'signal_type' => (string) $sig['type'],
                        'payload' => isset($sig['payload']) ? (string) $sig['payload'] : null,
                        'created_at' => $now,
                    ]);
                }
            }

            $inbound = VoiceSignal::query()
                ->where('room_id', $room->id)
                ->where('target_id', $freshPlayer->id)
                ->where('id', '>', $lastSignalId)
                ->orderBy('id')
                ->get(['id', 'sender_id', 'signal_type', 'payload'])
                ->map(static fn (VoiceSignal $s): array => [
                    'id' => $s->id,
                    'sender_id' => $s->sender_id,
                    'type' => $s->signal_type,
                    'payload' => $s->payload,
                ])
                ->all();

            $maxSignalId = $lastSignalId;
            if (! empty($inbound)) {
                $maxSignalId = max($lastSignalId, (int) end($inbound)['id']);
            }

            return [
                'allowed' => true,
                'max_signal_id' => $maxSignalId,
                'signals' => $inbound,
                'peers' => $this->activePeersPayload($room, $freshPlayer->id),
            ];
        });
    }

    /**
     * Clear all active voice sessions & signals when a room leaves an allowed voice phase.
     */
    public function clearRoomVoiceIfDisallowed(Room $room): void
    {
        if (Setting::isVoiceChatAllowedForRoom($room)) {
            return;
        }

        Player::query()
            ->where('room_id', $room->id)
            ->where('voice_joined', true)
            ->update(['voice_joined' => false]);

        VoiceSignal::query()->where('room_id', $room->id)->delete();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function activePeersPayload(Room $room, int $excludePlayerId): array
    {
        $round = Round::query()->where('room_id', $room->id)->latest('id')->first(['drawer_id', 'status']);
        $muteDrawer = Setting::getBool('voice_mute_drawer', true);
        $drawerLocked = $muteDrawer
            && $round
            && in_array($round->status, [RoundStatus::Countdown, RoundStatus::Drawing], true);

        return Player::query()
            ->where('room_id', $room->id)
            ->where('id', '!=', $excludePlayerId)
            ->where('voice_joined', true)
            ->orderBy('id')
            ->get(['id', 'username', 'avatar', 'voice_muted'])
            ->map(static fn (Player $p): array => [
                'id' => $p->id,
                'username' => $p->username,
                'avatar' => $p->avatar,
                'voice_muted' => (bool) $p->voice_muted || ($drawerLocked && (int) $round?->drawer_id === $p->id),
            ])
            ->values()
            ->all();
    }

    private function phaseDeniedMessage(?Room $room = null): string
    {
        if ($room && $room->voice_enabled === false) {
            return 'Audio chat has been disabled for this room by administrator';
        }

        $scope = Setting::effectiveVoiceChatScope();

        return match ($scope) {
            'disabled' => 'Audio chat is currently disabled by administrator',
            'lobby_only' => 'Audio chat is allowed only in the waiting lobby before the game starts',
            'game_only' => 'Audio chat is allowed only during active gameplay rounds',
            default => 'Audio chat is not available right now',
        };
    }
}
