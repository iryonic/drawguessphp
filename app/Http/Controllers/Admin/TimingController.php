<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateTimingRequest;
use App\Models\Round;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class TimingController extends Controller
{
    private const array BOOLEAN_KEYS = [
        'hints_enabled',
        'close_guess_hints_enabled',
    ];

    private const array TIMING_KEYS = [
        'default_round_duration',
        'min_round_duration',
        'max_round_duration',
        'choosing_duration',
        'countdown_duration',
        'round_end_duration',
        'results_countdown_seconds',
        'countdown_warning_seconds',
        'hints_enabled',
        'first_hint_percent',
        'second_hint_percent',
        'close_guess_hints_enabled',
        'close_guess_cooldown_seconds',
        'player_timeout_seconds',
        'active_guesser_window_seconds',
        'stale_player_purge_seconds',
        'cleanup_player_minutes',
        'cleanup_empty_room_hours',
        'cleanup_old_room_hours',
    ];

    public function index(): View
    {
        return view('admin.timing', [
            'settings' => Setting::allWithDefaults(),
            'defaults' => Setting::defaults(),
        ]);
    }

    public function update(UpdateTimingRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        foreach (self::BOOLEAN_KEYS as $key) {
            Setting::setValue($key, $request->has($key) ? '1' : '0');
            unset($validated[$key]);
        }

        // Enforce consistent ordering invariants across timing intervals
        $minRound = (int) $validated['min_round_duration'];
        $maxRound = max($minRound + 15, (int) $validated['max_round_duration']);
        $defRound = max($minRound, min($maxRound, (int) $validated['default_round_duration']));
        $validated['min_round_duration'] = $minRound;
        $validated['max_round_duration'] = $maxRound;
        $validated['default_round_duration'] = $defRound;

        $firstHint = (int) $validated['first_hint_percent'];
        $secondHint = max($firstHint + 5, min(95, (int) $validated['second_hint_percent']));
        $validated['first_hint_percent'] = $firstHint;
        $validated['second_hint_percent'] = $secondHint;

        $kickTimeout = (int) $validated['player_timeout_seconds'];
        $purgeSeconds = max($kickTimeout + 30, (int) $validated['stale_player_purge_seconds']);
        $validated['stale_player_purge_seconds'] = $purgeSeconds;

        if (array_key_exists('results_countdown_seconds', $validated) && $validated['results_countdown_seconds'] !== null) {
            $resultsCountdown = max(5, min(180, (int) $validated['results_countdown_seconds']));
            $validated['results_countdown_seconds'] = $resultsCountdown;
            Round::syncActiveGameOverDeadlines($resultsCountdown);
        } else {
            unset($validated['results_countdown_seconds']);
        }

        foreach ($validated as $key => $value) {
            Setting::setValue($key, (string) $value);
        }

        Cache::forget('api:settings');

        return redirect()
            ->route('admin.timing.index')
            ->with('msg', 'Timing controls saved and synchronized with active rooms.');
    }

    public function reset(): RedirectResponse
    {
        $defaults = Setting::defaults();
        foreach (self::TIMING_KEYS as $key) {
            Setting::setValue($key, $defaults[$key]);
        }

        Cache::forget('api:settings');

        return redirect()
            ->route('admin.timing.index')
            ->with('msg', 'All timing controls restored to factory defaults.');
    }
}
