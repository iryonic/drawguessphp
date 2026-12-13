<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Player;
use App\Models\Setting;
use App\Services\RoomService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PlayerController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $filter = (string) $request->query('filter', 'all');
        $timeoutSeconds = max(15, Setting::getInt('player_timeout_seconds', 90));

        $query = Player::query()->with('room:id,room_code,status,max_players');

        if ($search !== '') {
            $query->where(static function ($q) use ($search): void {
                $q->where('username', 'like', '%'.$search.'%')
                    ->orWhereHas('room', static fn ($rq) => $rq->where('room_code', 'like', '%'.$search.'%'));
            });
        }

        if ($filter === 'hosts') {
            $query->where('is_host', true);
        } elseif ($filter === 'active') {
            $query->where('last_active', '>=', now()->subSeconds($timeoutSeconds));
        } elseif ($filter === 'stale') {
            $query->where('last_active', '<', now()->subSeconds($timeoutSeconds));
        }

        $players = $query
            ->orderByDesc('last_active')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        $totalPlayers = Player::query()->count();
        $activeCount = Player::query()->where('last_active', '>=', now()->subSeconds($timeoutSeconds))->count();
        $hostsCount = Player::query()->where('is_host', true)->count();

        return view('admin.players', [
            'players' => $players,
            'search' => $search,
            'filter' => $filter,
            'total_players' => $totalPlayers,
            'active_count' => $activeCount,
            'hosts_count' => $hostsCount,
            'timeout_seconds' => $timeoutSeconds,
        ]);
    }

    public function update(Request $request, Player $player): RedirectResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'min:1', 'max:50'],
            'avatar' => ['required', 'string', 'max:10'],
            'score' => ['required', 'integer', 'min:0', 'max:999999'],
        ]);

        $player->update([
            'username' => trim($validated['username']),
            'avatar' => trim($validated['avatar']),
            'score' => (int) $validated['score'],
        ]);

        return back()->with('msg', "Updated player \"{$player->username}\".");
    }

    public function makeHost(Player $player, RoomService $roomService): RedirectResponse
    {
        $roomService->promoteToHost($player);

        return back()->with('msg', "{$player->username} promoted to room host.");
    }

    public function destroy(Player $player, RoomService $roomService): RedirectResponse
    {
        $name = $player->username;
        $roomService->kickPlayer($player);

        return back()->with('msg', "Removed {$name} from their room.");
    }

    public function purgeInactive(RoomService $roomService): RedirectResponse
    {
        $minutes = max(1, Setting::getInt('cleanup_player_minutes', 30));
        $staleCount = Player::query()->where('last_active', '<', now()->subMinutes($minutes))->count();
        $roomService->cleanupInactive();

        return back()->with('msg', "Purged {$staleCount} inactive player(s) (>{$minutes}m idle).");
    }
}
