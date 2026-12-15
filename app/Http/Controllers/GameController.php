<?php

namespace App\Http\Controllers;

use App\Models\Room;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class GameController extends Controller
{
    public function show(Request $request, string $roomCode): View
    {
        $upperCode = Str::upper($roomCode);
        $room = Room::query()->where('room_code', $upperCode)->first(['id', 'status', 'voice_enabled']);

        return view('game', [
            'room_code' => $upperCode,
            'room' => $room,
            'settings' => Setting::cached(),
            'is_mobile' => (bool) preg_match(
                '/Mobile|Android|BlackBerry|iPhone|iPad|iPod/',
                (string) $request->userAgent(),
            ),
        ]);
    }
}
