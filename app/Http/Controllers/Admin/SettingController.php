<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSettingsRequest;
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

        foreach ($validated as $key => $value) {
            Setting::setValue($key, trim((string) ($value ?? '')));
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
