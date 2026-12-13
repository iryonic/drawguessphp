<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class GameController extends Controller
{
    public function show(Request $request, string $roomCode): View
    {
        return view('game', [
            'room_code' => Str::upper($roomCode),
            'settings' => Setting::cached(),
            'is_mobile' => (bool) preg_match(
                '/Mobile|Android|BlackBerry|iPhone|iPad|iPod/',
                (string) $request->userAgent(),
            ),
        ]);
    }
}
