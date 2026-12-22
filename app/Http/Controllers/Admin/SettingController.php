<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSettingsRequest;
use App\Models\Player;
use App\Models\Room;
use App\Models\Round;
use App\Models\Setting;
use App\Services\VoiceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class SettingController extends Controller
{
    private const array BOOLEAN_KEYS = [
        'maintenance_mode',
        'allow_room_creation',
        'allow_public_rooms',
        'allow_midgame_join',
        'midgame_show_in_public_lobby',
        'midgame_allow_final_round',
        'midgame_allow_draw_turn',
        'hints_enabled',
        'close_guess_hints_enabled',
        'reactions_enabled',
        'skip_turn_enabled',
        'results_music_enabled',
        'voice_chat_enabled',
        'voice_mute_drawer',
        'voice_guess_enabled',
        'voice_guess_auto_submit',
        'profanity_filter_enabled',
    ];

    public function index(): View
    {
        return view('admin.settings', [
            'settings' => Setting::allWithDefaults(),
            'defaults' => Setting::defaults(),
        ]);
    }

    public function update(UpdateSettingsRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        foreach (self::BOOLEAN_KEYS as $key) {
            Setting::setValue($key, $request->boolean($key) ? '1' : '0');
            unset($validated[$key]);
        }

        // Keep defaults bounded cleanly below configured limits.
        $maxPlayersLimit = (int) $validated['max_players_limit'];
        $maxRoundsLimit = (int) $validated['max_rounds_limit'];
        $validated['default_max_players'] = min((int) $validated['default_max_players'], $maxPlayersLimit);
        $validated['default_max_rounds'] = min((int) $validated['default_max_rounds'], $maxRoundsLimit);

        if (array_key_exists('chat_sfx_mode', $validated) && $validated['chat_sfx_mode'] !== null) {
            $chatMode = Setting::normalizeChatSfxMode((string) $validated['chat_sfx_mode']);
            $validated['chat_sfx_mode'] = $chatMode;
            Setting::setValue('sfx_cue_chat_enabled', $chatMode === 'enabled' ? '1' : '0');
        }

        if (array_key_exists('results_countdown_seconds', $validated) && $validated['results_countdown_seconds'] !== null) {
            $countdownSecs = max(5, min(180, (int) $validated['results_countdown_seconds']));
            $validated['results_countdown_seconds'] = (string) $countdownSecs;
            Round::syncActiveGameOverDeadlines($countdownSecs);
        }

        if (array_key_exists('voice_chat_scope', $validated) && $validated['voice_chat_scope'] !== null) {
            $scope = Setting::normalizeVoiceChatScope((string) $validated['voice_chat_scope']);
            $validated['voice_chat_scope'] = $scope;
            if ($scope === 'disabled') {
                Setting::setValue('voice_chat_enabled', '0');
            }
        }

        if (array_key_exists('voice_max_participants', $validated) && $validated['voice_max_participants'] !== null) {
            $validated['voice_max_participants'] = (string) max(2, min(40, (int) $validated['voice_max_participants']));
        }

        if (array_key_exists('midgame_join_visibility', $validated) && $validated['midgame_join_visibility'] !== null) {
            $validated['midgame_join_visibility'] = Setting::normalizeMidgameVisibility((string) $validated['midgame_join_visibility']);
        }

        if (array_key_exists('midgame_initial_score_mode', $validated) && $validated['midgame_initial_score_mode'] !== null) {
            $validated['midgame_initial_score_mode'] = Setting::normalizeMidgameScoreMode((string) $validated['midgame_initial_score_mode']);
        }

        if (array_key_exists('voice_guess_lang', $validated) && $validated['voice_guess_lang'] !== null) {
            $validated['voice_guess_lang'] = Setting::normalizeVoiceGuessLang((string) $validated['voice_guess_lang']);
        }

        foreach ($validated as $key => $value) {
            if ($value === null) {
                continue;
            }
            Setting::setValue($key, trim((string) $value));
        }

        Cache::forget('api:settings');

        $voiceService = app(VoiceService::class);
        $this->disconnectDisallowedVoiceSessions($voiceService);

        return redirect()
            ->route('admin.settings.index')
            ->with('msg', 'Game configuration saved and applied to live sessions.');
    }

    public function toggleVoice(Request $request, VoiceService $voiceService): RedirectResponse
    {
        $targetEnabled = $request->has('enabled')
            ? filter_var($request->input('enabled'), FILTER_VALIDATE_BOOLEAN)
            : ! Setting::isVoiceChatEnabled();

        Setting::setValue('voice_chat_enabled', $targetEnabled ? '1' : '0');

        if ($targetEnabled) {
            $currentScope = Setting::normalizeVoiceChatScope(Setting::getString('voice_chat_scope', 'always'));
            if ($currentScope === 'disabled') {
                Setting::setValue('voice_chat_scope', 'always');
            }
        }

        Cache::forget('api:settings');

        if (! $targetEnabled) {
            $this->disconnectDisallowedVoiceSessions($voiceService);
        }

        return redirect()
            ->back()
            ->with('msg', $targetEnabled
                ? 'Voice / audio chat enabled for players.'
                : 'Voice / audio chat disabled across all rooms.');
    }

    public function toggleMidgameJoin(Request $request): RedirectResponse
    {
        $targetEnabled = $request->has('enabled')
            ? filter_var($request->input('enabled'), FILTER_VALIDATE_BOOLEAN)
            : ! Setting::getBool('allow_midgame_join', true);

        Setting::setValue('allow_midgame_join', $targetEnabled ? '1' : '0');
        Cache::forget('api:settings');

        return redirect()
            ->back()
            ->with('msg', $targetEnabled
                ? 'Mid-game joining enabled globally across eligible rooms.'
                : 'Mid-game joining disabled globally.');
    }

    public function reset(): RedirectResponse
    {
        foreach (Setting::defaults() as $key => $value) {
            Setting::setValue($key, $value);
        }

        Cache::forget('api:settings');

        return redirect()
            ->route('admin.settings.index')
            ->with('msg', 'All game configuration values restored to defaults.');
    }

    private function disconnectDisallowedVoiceSessions(VoiceService $voiceService): void
    {
        $activeRoomIds = Player::query()->where('voice_joined', true)->distinct()->pluck('room_id');
        if ($activeRoomIds->isNotEmpty()) {
            Room::query()->whereIn('id', $activeRoomIds)->each(static fn (Room $room) => $voiceService->clearRoomVoiceIfDisallowed($room));
        }
    }
}
