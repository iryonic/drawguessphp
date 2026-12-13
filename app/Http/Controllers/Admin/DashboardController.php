<?php

namespace App\Http\Controllers\Admin;

use App\Enums\MessageType;
use App\Enums\RoomStatus;
use App\Enums\WordDifficulty;
use App\Http\Controllers\Controller;
use App\Models\Avatar;
use App\Models\Feedback;
use App\Models\LoginAttempt;
use App\Models\Message;
use App\Models\Player;
use App\Models\Room;
use App\Models\Setting;
use App\Models\Stroke;
use App\Models\Word;
use App\Services\RoomService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $settings = Setting::allWithDefaults();
        $timeoutSeconds = max(15, (int) ($settings['player_timeout_seconds'] ?? 90));

        $totalPlayers = Player::query()->count();
        $activePlayers = Player::query()
            ->where('last_active', '>=', now()->subSeconds($timeoutSeconds))
            ->count();

        $totalRooms = Room::query()->count();
        $activeRooms = Room::query()->where('status', RoomStatus::Playing)->count();
        $lobbyRooms = Room::query()->where('status', RoomStatus::Lobby)->count();
        $finishedRooms = Room::query()->where('status', RoomStatus::Finished)->count();

        $totalWords = Word::query()->count();
        $easyCount = Word::query()->where('difficulty', WordDifficulty::Easy)->count();
        $mediumCount = Word::query()->where('difficulty', WordDifficulty::Medium)->count();
        $hardCount = Word::query()->where('difficulty', WordDifficulty::Hard)->count();

        $rooms = Room::query()
            ->withCount('players')
            ->with(['host:id,username', 'latestRound:id,room_id,round_number,status'])
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        $recentFeedbacks = Feedback::query()
            ->orderByDesc('created_at')
            ->limit(4)
            ->get();

        $totalFeedbacks = Feedback::query()->count();
        $avgRating = $totalFeedbacks > 0 ? (float) (Feedback::query()->avg('rating') ?? 0) : 0.0;

        $diffStats = Word::query()
            ->selectRaw('difficulty, COUNT(*) as c')
            ->groupBy('difficulty')
            ->get();

        return view('admin.index', [
            'total_players' => $totalPlayers,
            'active_players' => $activePlayers,
            'total_rooms' => $totalRooms,
            'active_rooms' => $activeRooms,
            'lobby_rooms' => $lobbyRooms,
            'finished_rooms' => $finishedRooms,
            'total_words' => $totalWords,
            'avatars_count' => Avatar::query()->count(),
            'messages_count' => Message::query()->count(),
            'guesses_count' => Message::query()->where('type', MessageType::Guess)->count(),
            'strokes_count' => Stroke::query()->count(),
            'total_feedbacks' => $totalFeedbacks,
            'avg_rating' => $avgRating,
            'lockout_count' => LoginAttempt::query()->where('attempt_time', '>', now()->subMinutes(10))->count(),
            'recent_feedbacks' => $recentFeedbacks,
            'rooms' => $rooms,
            'diff_stats' => $diffStats,
            'easy_count' => $easyCount,
            'medium_count' => $mediumCount,
            'hard_count' => $hardCount,
            'settings' => $settings,
        ]);
    }

    public function stats(): JsonResponse
    {
        $timeoutSeconds = max(15, Setting::getInt('player_timeout_seconds', 90));

        return response()->json([
            'rooms' => Room::query()->count(),
            'playing' => Room::query()->where('status', RoomStatus::Playing)->count(),
            'lobby' => Room::query()->where('status', RoomStatus::Lobby)->count(),
            'players' => Player::query()->count(),
            'active_players' => Player::query()->where('last_active', '>=', now()->subSeconds($timeoutSeconds))->count(),
            'words' => Word::query()->count(),
            'feedbacks' => Feedback::query()->count(),
        ]);
    }

    public function cleanup(Request $request, RoomService $roomService): RedirectResponse
    {
        $scope = (string) $request->input('scope', 'old_rooms');

        if ($scope === 'full') {
            $roomService->cleanupInactive();

            return redirect()
                ->route('admin.dashboard')
                ->with('msg', 'Full cleanup finished: stale players, empty rooms, and expired sessions removed.');
        }

        if ($scope === 'empty_rooms') {
            $deleted = Room::query()->whereDoesntHave('players')->delete();

            return redirect()
                ->route('admin.dashboard')
                ->with('msg', "Removed {$deleted} empty room(s).");
        }

        $hours = max(1, (int) $request->input('hours', Setting::getInt('cleanup_old_room_hours', 24)));
        Room::query()
            ->where('created_at', '<', now()->subHours($hours))
            ->delete();

        return redirect()
            ->route('admin.dashboard')
            ->with('msg', 'Cleanup executed successfully!');
    }

    public function clearCache(): RedirectResponse
    {
        Cache::forget('api:settings');
        Cache::forget('api:avatars');

        return redirect()
            ->route('admin.dashboard')
            ->with('msg', 'Application API caches cleared (settings & avatars).');
    }
}
