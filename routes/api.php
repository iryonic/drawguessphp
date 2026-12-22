<?php

use App\Http\Controllers\Api\AvatarController;
use App\Http\Controllers\Api\ChatController;
use App\Http\Controllers\Api\DrawController;
use App\Http\Controllers\Api\FeedbackController;
use App\Http\Controllers\Api\GameStateController;
use App\Http\Controllers\Api\RoomController;
use App\Http\Controllers\Api\ScoreController;
use App\Http\Controllers\Api\SettingController;
use App\Http\Controllers\Api\VoiceController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:api')->group(function (): void {
    Route::get('/avatars', [AvatarController::class, 'index']);
    Route::get('/settings', [SettingController::class, 'index']);
    Route::get('/rooms/public', [RoomController::class, 'publicRooms']);

    Route::middleware('throttle:public-writes')->group(function (): void {
        Route::post('/feedback', [FeedbackController::class, 'store']);
        Route::post('/rooms', [RoomController::class, 'store']);
        Route::post('/rooms/join', [RoomController::class, 'join']);
        Route::post('/rooms/quick-play', [RoomController::class, 'quickPlay']);
    });

    Route::middleware('player.auth')->group(function (): void {
        Route::post('/rooms/leave', [RoomController::class, 'leave']);
        Route::get('/score', [ScoreController::class, 'show']);
        Route::get('/rooms/{roomId}/score', [ScoreController::class, 'show'])->whereNumber('roomId');

        Route::post('/game/sync', [GameStateController::class, 'sync']);
        Route::post('/game/start', [GameStateController::class, 'start']);
        Route::post('/game/select-word', [GameStateController::class, 'selectWord']);
        Route::post('/game/skip-turn', [GameStateController::class, 'skipTurn']);
        Route::post('/game/kick', [GameStateController::class, 'kick']);
        Route::post('/game-state', [GameStateController::class, 'handle']);

        Route::get('/chat/messages', [ChatController::class, 'index']);
        Route::post('/chat/messages', [ChatController::class, 'store']);
        Route::post('/chat/reactions', [ChatController::class, 'reaction']);

        Route::post('/voice/state', [VoiceController::class, 'updateState']);
        Route::post('/voice/sync', [VoiceController::class, 'sync']);
    });
});

// High-frequency real-time stroke transport avoids shared API throttling bottlenecks
Route::middleware(['player.auth'])->group(function (): void {
    Route::get('/draw/strokes', [DrawController::class, 'index']);
    Route::post('/draw/rtc', [DrawController::class, 'rtcSignal'])->middleware('throttle:draw');
    Route::post('/draw/strokes', [DrawController::class, 'store'])->middleware('throttle:draw');
    Route::post('/draw/clear', [DrawController::class, 'clear'])->middleware('throttle:draw');
    Route::post('/draw/undo', [DrawController::class, 'undo'])->middleware('throttle:draw');
    Route::post('/draw/fill', [DrawController::class, 'fill'])->middleware('throttle:draw');
});
