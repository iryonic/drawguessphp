<?php

namespace App\Http\Controllers\Admin;

use App\Enums\MessageType;
use App\Enums\RoomDifficulty;
use App\Enums\RoomStatus;
use App\Enums\RoundStatus;
use App\Http\Controllers\Controller;
use App\Models\Message;
use App\Models\Player;
use App\Models\Room;
use App\Models\Setting;
use App\Models\Stroke;
use App\Services\GameStateService;
use App\Services\RoomService;
use App\Services\VoiceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class RoomController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $statusFilter = (string) $request->query('status', '');

        $query = Room::query()
            ->withCount('players')
            ->with([
                'host:id,username',
                'latestRound.word:id,word',
                'players' => static fn ($q) => $q->select(['id', 'room_id', 'avatar']),
            ]);

        if ($search !== '') {
            $query->where(static function ($q) use ($search): void {
                $q->where('room_code', 'like', '%'.$search.'%')
                    ->orWhereHas('host', static fn ($hq) => $hq->where('username', 'like', '%'.$search.'%'));
            });
        }

        if (in_array($statusFilter, ['lobby', 'playing', 'finished'], true)) {
            $query->where('status', $statusFilter);
        }

        $rooms = $query->orderByDesc('created_at')->get();

        return view('admin.rooms', [
            'rooms' => $rooms,
            'search' => $search,
            'status_filter' => $statusFilter,
            'counts' => [
                'all' => Room::query()->count(),
                'lobby' => Room::query()->where('status', RoomStatus::Lobby)->count(),
                'playing' => Room::query()->where('status', RoomStatus::Playing)->count(),
                'finished' => Room::query()->where('status', RoomStatus::Finished)->count(),
            ],
        ]);
    }

    public function show(Room $room): View
    {
        $room->load([
            'host:id,username',
            'players' => static fn ($q) => $q->orderByDesc('score')->orderBy('turn_order')->orderBy('id'),
            'latestRound.word:id,word,difficulty',
            'latestRound.drawer:id,username,avatar',
        ]);

        $messages = Message::query()
            ->with('player:id,username,avatar')
            ->where('room_id', $room->id)
            ->latest('id')
            ->limit(60)
            ->get()
            ->reverse()
            ->values();

        $currentRound = $room->latestRound;
        $strokesCount = $currentRound ? Stroke::query()->where('round_id', $currentRound->id)->count() : 0;

        return view('admin.rooms_show', [
            'room' => $room,
            'messages' => $messages,
            'strokes_count' => $strokesCount,
            'timeout_seconds' => max(15, Setting::getInt('player_timeout_seconds', 90)),
        ]);
    }

    public function update(Request $request, Room $room): RedirectResponse
    {
        $minDur = max(10, min(120, Setting::getInt('min_round_duration', 15)));
        $maxDur = max($minDur + 15, min(600, Setting::getInt('max_round_duration', 300)));

        $validated = $request->validate([
            'max_rounds' => ['required', 'integer', 'min:1', 'max:30'],
            'round_duration' => ['required', 'integer', 'min:'.$minDur, 'max:'.$maxDur],
            'max_players' => ['required', 'integer', 'min:2', 'max:40'],
            'word_difficulty' => ['nullable', 'string', Rule::in(array_column(RoomDifficulty::cases(), 'value'))],
            'voice_enabled' => ['nullable', 'boolean'],
            'allow_midgame_join' => ['nullable', 'boolean'],
        ]);

        $updatePayload = [
            'max_rounds' => (int) $validated['max_rounds'],
            'round_duration' => (int) $validated['round_duration'],
            'max_players' => (int) $validated['max_players'],
            'word_difficulty' => $validated['word_difficulty'] ?? ($room->word_difficulty?->value ?? 'mixed'),
        ];

        if ($request->exists('voice_enabled')) {
            $updatePayload['voice_enabled'] = (bool) $request->boolean('voice_enabled');
        }

        if ($request->exists('allow_midgame_join')) {
            $updatePayload['allow_midgame_join'] = (bool) $request->boolean('allow_midgame_join');
        }

        $room->update($updatePayload);

        if (array_key_exists('voice_enabled', $updatePayload) && ! $updatePayload['voice_enabled']) {
            app(VoiceService::class)->clearRoomVoiceIfDisallowed($room->fresh() ?? $room);
        }

        return redirect()
            ->route('admin.rooms.show', $room)
            ->with('msg', "Room {$room->room_code} settings updated.");
    }

    public function action(Request $request, Room $room, GameStateService $gameState): RedirectResponse
    {
        $action = (string) $request->input('action', '');

        try {
            match ($action) {
                'start_game' => $gameState->forceStartGame($room),
                'next_turn' => $gameState->forceNextTurn($room),
                'end_game' => $gameState->forceEndGame($room),
                'reset_lobby' => $gameState->resetRoomToLobby($room),
                'clear_canvas' => $this->clearRoomCanvas($room),
                'clear_chat' => $this->clearRoomChat($room),
                'toggle_voice' => $this->toggleRoomVoice($room),
                'toggle_midgame_join' => $this->toggleRoomMidgameJoin($room),
                'announce' => $this->sendAnnouncement($room, (string) $request->input('announcement', '')),
                'add_time_15' => $this->adjustRoundTimer($room, 15),
                'add_time_30' => $this->adjustRoundTimer($room, 30),
                'sub_time_15' => $this->adjustRoundTimer($room, -15),
                'set_time' => $this->setRoundTimer($room, (int) $request->input('seconds', 0)),
                'expire_phase' => $this->expireRoundTimer($room),
                default => throw new RuntimeException('Unknown moderation action', 422),
            };
        } catch (RuntimeException $e) {
            return redirect()
                ->route('admin.rooms.show', $room)
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.rooms.show', $room)
            ->with('msg', 'Room action executed: '.str_replace('_', ' ', $action).'.');
    }

    public function playerAction(Request $request, Room $room, Player $player, RoomService $roomService): RedirectResponse
    {
        abort_if($player->room_id !== $room->id, 404);

        $action = (string) $request->input('action', '');

        if ($action === 'make_host') {
            $roomService->promoteToHost($player);

            return redirect()
                ->route('admin.rooms.show', $room)
                ->with('msg', "{$player->username} is now room host.");
        }

        if ($action === 'kick') {
            $username = $player->username;
            $roomService->kickPlayer($player);

            return redirect()
                ->route('admin.rooms.show', $room)
                ->with('msg', "Removed {$username} from room {$room->room_code}.");
        }

        if ($action === 'set_score') {
            $validated = $request->validate([
                'score' => ['required', 'integer', 'min:0', 'max:999999'],
            ]);
            $player->update(['score' => (int) $validated['score']]);

            return redirect()
                ->route('admin.rooms.show', $room)
                ->with('msg', "Updated {$player->username}'s score to {$validated['score']}.");
        }

        return redirect()->route('admin.rooms.show', $room);
    }

    public function destroyMessage(Room $room, Message $message): RedirectResponse
    {
        abort_if($message->room_id !== $room->id, 404);
        $message->delete();

        return redirect()
            ->route('admin.rooms.show', $room)
            ->with('msg', 'Message removed.');
    }

    public function destroy(Room $room): RedirectResponse
    {
        $roomId = $room->id;
        $room->delete();

        return redirect()
            ->route('admin.rooms.index')
            ->with('msg', "Room session #{$roomId} permanently terminated.");
    }

    public function bulkTerminate(Request $request): RedirectResponse
    {
        $ids = array_values(array_filter(
            array_map('intval', (array) $request->input('selected_rooms', [])),
            static fn (int $id): bool => $id > 0,
        ));

        if (empty($ids)) {
            return redirect()->route('admin.rooms.index');
        }

        Room::query()->whereIn('id', $ids)->delete();

        return redirect()
            ->route('admin.rooms.index')
            ->with('msg', 'Bulk termination successful for '.count($ids).' sessions.');
    }

    private function clearRoomCanvas(Room $room): void
    {
        $round = $room->latestRound()->first();
        if (! $round || $round->status !== RoundStatus::Drawing) {
            throw new RuntimeException('Canvas can only be cleared during an active drawing phase', 422);
        }

        Stroke::query()->create([
            'round_id' => $round->id,
            'color' => 'CLEAR',
            'size' => 0,
            'points' => [],
            'sequence_id' => 999999,
            'is_start' => false,
            'created_at' => now(),
        ]);
    }

    private function clearRoomChat(Room $room): void
    {
        Message::query()->where('room_id', $room->id)->delete();
        Message::query()->create([
            'room_id' => $room->id,
            'message' => 'Chat history cleared by administrator',
            'type' => MessageType::System,
            'created_at' => now(),
        ]);
    }

    private function toggleRoomVoice(Room $room): void
    {
        $enable = $room->voice_enabled === false;
        $room->update(['voice_enabled' => $enable]);

        if (! $enable) {
            app(VoiceService::class)->clearRoomVoiceIfDisallowed($room->fresh() ?? $room);
        }

        Message::query()->create([
            'room_id' => $room->id,
            'message' => $enable
                ? '[ADMIN] Audio chat re-enabled for this room'
                : '[ADMIN] Audio chat disabled for this room',
            'type' => MessageType::System,
            'created_at' => now(),
        ]);
    }

    private function toggleRoomMidgameJoin(Room $room): void
    {
        $enable = $room->allow_midgame_join === false;
        $room->update(['allow_midgame_join' => $enable]);

        Message::query()->create([
            'room_id' => $room->id,
            'message' => $enable
                ? '[ADMIN] Mid-game joining opened for this room'
                : '[ADMIN] Mid-game joining locked for this room',
            'type' => MessageType::System,
            'created_at' => now(),
        ]);
    }

    private function sendAnnouncement(Room $room, string $rawText): void
    {
        $text = mb_substr(trim($rawText), 0, 220);
        if ($text === '') {
            throw new RuntimeException('Announcement text cannot be empty', 422);
        }

        Message::query()->create([
            'room_id' => $room->id,
            'message' => '[ADMIN] '.$text,
            'type' => MessageType::System,
            'created_at' => now(),
        ]);
    }

    private function adjustRoundTimer(Room $room, int $deltaSeconds): void
    {
        $round = $room->latestRound()->first();
        if (! $round || ! $round->end_time || $round->status === RoundStatus::GameOver) {
            throw new RuntimeException('Room has no active timed phase to adjust', 422);
        }

        $now = now();
        $base = $round->end_time->greaterThan($now) ? $round->end_time->copy() : $now->copy();
        $target = $base->addSeconds($deltaSeconds);
        $clamped = $target->lessThan($now->copy()->addSeconds(2))
            ? $now->copy()->addSeconds(2)
            : ($target->greaterThan($now->copy()->addSeconds(600)) ? $now->copy()->addSeconds(600) : $target);

        $round->update(['end_time' => $clamped]);

        $label = $deltaSeconds >= 0 ? '+'.$deltaSeconds.'s' : $deltaSeconds.'s';
        Message::query()->create([
            'room_id' => $room->id,
            'message' => "[ADMIN] Adjusted timer ({$label})",
            'type' => MessageType::System,
            'created_at' => now(),
        ]);
    }

    private function setRoundTimer(Room $room, int $seconds): void
    {
        $round = $room->latestRound()->first();
        if (! $round || ! $round->end_time || $round->status === RoundStatus::GameOver) {
            throw new RuntimeException('Room has no active timed phase to adjust', 422);
        }

        $safeSeconds = max(1, min(600, $seconds));
        $round->update(['end_time' => now()->addSeconds($safeSeconds)]);

        Message::query()->create([
            'room_id' => $room->id,
            'message' => "[ADMIN] Set remaining timer to {$safeSeconds}s",
            'type' => MessageType::System,
            'created_at' => now(),
        ]);
    }

    private function expireRoundTimer(Room $room): void
    {
        $round = $room->latestRound()->first();
        if (! $round || $round->status === RoundStatus::GameOver) {
            throw new RuntimeException('Room has no active timed phase to end', 422);
        }

        $round->update(['end_time' => now()]);

        Message::query()->create([
            'room_id' => $room->id,
            'message' => '[ADMIN] Ended current phase early',
            'type' => MessageType::System,
            'created_at' => now(),
        ]);
    }
}
