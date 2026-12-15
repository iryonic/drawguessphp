<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSettingsRequest;
use App\Models\Round;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class SettingController extends Controller
{
    private const array BOOLEAN_KEYS = [
        'maintenance_mode',
        'allow_room_creation',
        'allow_public_rooms',
        'hints_enabled',
        'close_guess_hints_enabled',
        'reactions_enabled',
        'skip_turn_enabled',
        'results_music_enabled',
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
            Setting::setValue($key, $request->has($key) ? '1' : '0');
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

        foreach ($validated as $key => $value) {
            if ($value === null) {
                continue;
            }
            Setting::setValue($key, trim((string) $value));
        }

        Cache::forget('api:settings');

        return redirect()
            ->route('admin.settings.index')
            ->with('msg', 'Game configuration saved and applied to live sessions.');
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
}
