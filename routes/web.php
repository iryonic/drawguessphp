<?php

use App\Http\Controllers\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Admin\AvatarController as AdminAvatarController;
use App\Http\Controllers\Admin\CmsController as AdminCmsController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\FeedbackController as AdminFeedbackController;
use App\Http\Controllers\Admin\MusicController as AdminMusicController;
use App\Http\Controllers\Admin\PlayerController as AdminPlayerController;
use App\Http\Controllers\Admin\ProfileController as AdminProfileController;
use App\Http\Controllers\Admin\PwaController as AdminPwaController;
use App\Http\Controllers\Admin\RoomController as AdminRoomController;
use App\Http\Controllers\Admin\SettingController as AdminSettingController;
use App\Http\Controllers\Admin\ThemeController as AdminThemeController;
use App\Http\Controllers\Admin\TimingController as AdminTimingController;
use App\Http\Controllers\Admin\WordController as AdminWordController;
use App\Http\Controllers\FeedbackController;
use App\Http\Controllers\GameController;
use App\Http\Controllers\LobbyController;
use App\Http\Controllers\ManifestController;
use App\Http\Controllers\PageController;
use Illuminate\Support\Facades\Route;

Route::get('/', [LobbyController::class, 'index'])->name('lobby');
Route::get('/home', [LobbyController::class, 'index'])->name('home');
Route::get('/lobby', [LobbyController::class, 'index'])->name('lobby.alias');
Route::get('/how-to-play', [LobbyController::class, 'howToPlay'])->name('how-to-play');
Route::get('/feedback', [FeedbackController::class, 'create'])->name('feedback.create');
Route::get('/page/{slug}', [PageController::class, 'show'])->where('slug', '[a-z0-9-]+')->name('page.show');
Route::get('/manifest.webmanifest', [ManifestController::class, 'show'])->name('pwa.manifest');
Route::get('/room/{roomCode}', [GameController::class, 'show'])
    ->where('roomCode', '[A-Za-z0-9]+')
    ->name('room.show');

Route::prefix('admin')->name('admin.')->group(function (): void {
    Route::middleware('guest:admin')->group(function (): void {
        Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [AdminAuthController::class, 'login'])->name('login.submit');
    });

    Route::middleware('auth:admin')->group(function (): void {
        Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');

        Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::get('/stats', [AdminDashboardController::class, 'stats'])->name('stats');
        Route::post('/cleanup', [AdminDashboardController::class, 'cleanup'])->name('cleanup');
        Route::post('/cache-clear', [AdminDashboardController::class, 'clearCache'])->name('cache-clear');

        Route::get('/rooms', [AdminRoomController::class, 'index'])->name('rooms.index');
        Route::post('/rooms/bulk-terminate', [AdminRoomController::class, 'bulkTerminate'])->name('rooms.bulk-terminate');
        Route::get('/rooms/{room}', [AdminRoomController::class, 'show'])->name('rooms.show');
        Route::patch('/rooms/{room}', [AdminRoomController::class, 'update'])->name('rooms.update');
        Route::post('/rooms/{room}/action', [AdminRoomController::class, 'action'])->name('rooms.action');
        Route::post('/rooms/{room}/players/{player}/action', [AdminRoomController::class, 'playerAction'])->name('rooms.player-action');
        Route::delete('/rooms/{room}/messages/{message}', [AdminRoomController::class, 'destroyMessage'])->name('rooms.messages.destroy');
        Route::delete('/rooms/{room}', [AdminRoomController::class, 'destroy'])->name('rooms.destroy');

        Route::get('/players', [AdminPlayerController::class, 'index'])->name('players.index');
        Route::post('/players/purge-inactive', [AdminPlayerController::class, 'purgeInactive'])->name('players.purge');
        Route::patch('/players/{player}', [AdminPlayerController::class, 'update'])->name('players.update');
        Route::post('/players/{player}/make-host', [AdminPlayerController::class, 'makeHost'])->name('players.make-host');
        Route::delete('/players/{player}', [AdminPlayerController::class, 'destroy'])->name('players.destroy');

        Route::get('/words', [AdminWordController::class, 'index'])->name('words.index');
        Route::get('/words/export', [AdminWordController::class, 'export'])->name('words.export');
        Route::post('/words/bulk-add', [AdminWordController::class, 'bulkStore'])->name('words.bulk-store');
        Route::post('/words/bulk-action', [AdminWordController::class, 'bulkAction'])->name('words.bulk-action');
        Route::put('/words/{word}', [AdminWordController::class, 'update'])->name('words.update');
        Route::delete('/words/{word}', [AdminWordController::class, 'destroy'])->name('words.destroy');

        Route::get('/avatars', [AdminAvatarController::class, 'index'])->name('avatars.index');
        Route::post('/avatars', [AdminAvatarController::class, 'store'])->name('avatars.store');
        Route::post('/avatars/restore-defaults', [AdminAvatarController::class, 'restoreDefaults'])->name('avatars.restore');
        Route::delete('/avatars', [AdminAvatarController::class, 'bulkDestroy'])->name('avatars.bulk-destroy');

        Route::get('/music', [AdminMusicController::class, 'index'])->name('music.index');
        Route::post('/music', [AdminMusicController::class, 'update'])->name('music.update');
        Route::post('/music/select', [AdminMusicController::class, 'selectTrack'])->name('music.select');
        Route::delete('/music/track', [AdminMusicController::class, 'destroyTrack'])->name('music.destroy-track');
        Route::delete('/music/sfx-clip', [AdminMusicController::class, 'destroySfxClip'])->name('music.destroy-sfx-clip');
        Route::post('/music/reset', [AdminMusicController::class, 'reset'])->name('music.reset');

        Route::get('/pwa', [AdminPwaController::class, 'index'])->name('pwa.index');
        Route::put('/pwa', [AdminPwaController::class, 'update'])->name('pwa.update');
        Route::post('/pwa/regenerate', [AdminPwaController::class, 'regenerate'])->name('pwa.regenerate');
        Route::post('/pwa/reset', [AdminPwaController::class, 'reset'])->name('pwa.reset');

        Route::get('/customize', [AdminThemeController::class, 'index'])->name('customize.index');
        Route::put('/customize', [AdminThemeController::class, 'update'])->name('customize.update');
        Route::post('/customize/reset', [AdminThemeController::class, 'reset'])->name('customize.reset');

        Route::get('/settings', [AdminSettingController::class, 'index'])->name('settings.index');
        Route::put('/settings', [AdminSettingController::class, 'update'])->name('settings.update');
        Route::post('/settings/voice-toggle', [AdminSettingController::class, 'toggleVoice'])->name('settings.voice-toggle');
        Route::post('/settings/midgame-toggle', [AdminSettingController::class, 'toggleMidgameJoin'])->name('settings.midgame-toggle');
        Route::post('/settings/reset', [AdminSettingController::class, 'reset'])->name('settings.reset');

        Route::get('/timing', [AdminTimingController::class, 'index'])->name('timing.index');
        Route::put('/timing', [AdminTimingController::class, 'update'])->name('timing.update');
        Route::post('/timing/reset', [AdminTimingController::class, 'reset'])->name('timing.reset');

        Route::get('/cms', [AdminCmsController::class, 'index'])->name('cms.index');
        Route::put('/cms', [AdminCmsController::class, 'update'])->name('cms.update');
        Route::post('/cms/reset', [AdminCmsController::class, 'reset'])->name('cms.reset');
        Route::post('/cms/pages', [AdminCmsController::class, 'storePage'])->name('cms.pages.store');
        Route::put('/cms/pages/{cmsPage}', [AdminCmsController::class, 'updatePage'])->name('cms.pages.update');
        Route::delete('/cms/pages/{cmsPage}', [AdminCmsController::class, 'destroyPage'])->name('cms.pages.destroy');

        Route::get('/feedbacks', [AdminFeedbackController::class, 'index'])->name('feedbacks.index');
        Route::delete('/feedbacks/{feedback}', [AdminFeedbackController::class, 'destroy'])->name('feedbacks.destroy');

        Route::get('/profile', [AdminProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/profile', [AdminProfileController::class, 'update'])->name('profile.update');
        Route::post('/admins', [AdminProfileController::class, 'storeAdmin'])->name('admins.store');
        Route::delete('/admins/{adminUser}', [AdminProfileController::class, 'destroyAdmin'])->name('admins.destroy');
        Route::delete('/security/lockouts', [AdminProfileController::class, 'clearLockouts'])->name('security.clear-lockouts');
    });
});
