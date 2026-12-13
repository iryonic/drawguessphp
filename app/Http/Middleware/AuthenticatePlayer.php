<?php

namespace App\Http\Middleware;

use App\Models\Player;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticatePlayer
{
    public function handle(Request $request, Closure $next): Response
    {
        $rawToken = $request->bearerToken()
            ?? $request->header('X-Player-Token')
            ?? $request->input('token', '');

        if (! is_string($rawToken) || $rawToken === '') {
            return response()->json([
                'success' => false,
                'error' => 'Invalid Session',
            ], 401);
        }

        $player = Player::query()->where('session_token', $rawToken)->first();

        if (! $player) {
            return response()->json([
                'success' => false,
                'error' => 'Invalid Session',
            ], 401);
        }

        $request->attributes->set('player', $player);

        return $next($request);
    }
}
