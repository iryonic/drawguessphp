@extends('admin.layouts.app')

@section('title', 'Timing Controls')
@section('page_title', 'Timing & Tempo Control Studio')
@section('page_subtitle', 'Configure turn phase durations, countdowns, hint reveal percentages, warning thresholds, and cleanup intervals')

@section('header_actions')
    <div class="flex items-center gap-2">
        <a href="{{ route('admin.rooms.index') }}" class="studio-btn bg-white hover:bg-pop-blue text-xs font-bold px-3.5 py-2">
            Live Room Timers &rarr;
        </a>
        <form method="POST" action="{{ route('admin.timing.reset') }}" data-confirm="Restore all match timers, hint schedules, and timeout windows back to factory defaults?">
            @csrf
            <button type="submit" class="studio-btn bg-white hover:bg-pop-red text-xs font-bold px-3.5 py-2">
                Reset Timing Defaults
            </button>
        </form>
        <button type="submit" form="timing-form" class="studio-btn bg-pop-yellow hover:bg-amber-300 text-xs sm:text-sm font-bold px-4 py-2">
            Save Timing Controls
        </button>
    </div>
@endsection

@section('content')
@if ($errors->any())
    <div class="mb-5 bg-pop-red/30 border-2 border-ink rounded-2xl p-4 shadow-[4px_4px_0_#1e1e1e]">
        <div class="font-bold text-sm mb-1">Please review the following timing validation errors:</div>
        <ul class="list-disc pl-5 text-xs space-y-0.5 font-medium">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form id="timing-form" method="POST" action="{{ route('admin.timing.update') }}" class="space-y-6">
    @csrf
    @method('PUT')

    <!-- 1-Click Tempo Presets + Live Cycle Visualization -->
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
        <div class="xl:col-span-6 studio-card p-5 space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-base font-bold">1-Click Game Tempo Presets</h2>
                    <p class="text-xs text-gray-500 font-medium">Apply a complete timing profile with one click, then fine-tune below.</p>
                </div>
                <span class="font-mono text-[10px] font-bold px-2 py-0.5 rounded bg-pop-blue/30 border border-ink">Instant Fill</span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <button type="button" onclick="applyTempoPreset('blitz')" class="studio-btn bg-pop-pink/25 hover:bg-pop-pink/45 p-3 text-left">
                    <div class="text-xs font-bold flex items-center gap-1.5">
                        <x-icon name="bolt" class="w-3.5 h-3.5 shrink-0" />
                        <span>Blitz Speed</span>
                    </div>
                    <div class="font-mono text-[11px] text-gray-700 mt-1">30s draw &bull; 8s pick &bull; 2s prep</div>
                </button>
                <button type="button" onclick="applyTempoPreset('classic')" class="studio-btn bg-pop-yellow/35 hover:bg-pop-yellow/60 p-3 text-left">
                    <div class="text-xs font-bold flex items-center gap-1.5">
                        <x-icon name="scale" class="w-3.5 h-3.5 shrink-0" />
                        <span>Classic Balanced</span>
                    </div>
                    <div class="font-mono text-[11px] text-gray-700 mt-1">60s draw &bull; 15s pick &bull; 3s prep</div>
                </button>
                <button type="button" onclick="applyTempoPreset('studio')" class="studio-btn bg-pop-green/35 hover:bg-pop-green/60 p-3 text-left">
                    <div class="text-xs font-bold flex items-center gap-1.5">
                        <x-icon name="palette" class="w-3.5 h-3.5 shrink-0" />
                        <span>Art Studio</span>
                    </div>
                    <div class="font-mono text-[11px] text-gray-700 mt-1">120s draw &bull; 25s pick &bull; 5s prep</div>
                </button>
            </div>
        </div>

        <!-- Live Turn Cycle Breakdown Bar -->
        <div class="xl:col-span-6 studio-card p-5 space-y-3">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold">Turn Lifecycle Timeline Preview</h2>
                    <p class="text-xs text-gray-500 font-medium">Total single-turn duration using default draw time</p>
                </div>
                <span id="timeline-total-badge" class="font-mono text-xs font-black bg-pop-yellow px-2.5 py-1 rounded-lg border-2 border-ink tabular-nums">86s total</span>
            </div>

            <div id="timeline-bar" class="w-full h-8 rounded-xl border-2 border-ink overflow-hidden flex text-[10px] font-mono font-bold text-ink">
                <div id="seg-choose" class="bg-pop-purple/70 flex items-center justify-center truncate px-1 border-r border-ink">Pick</div>
                <div id="seg-countdown" class="bg-pop-orange/80 flex items-center justify-center truncate px-1 border-r border-ink">Prep</div>
                <div id="seg-draw" class="bg-pop-green/80 flex items-center justify-center truncate px-1 border-r border-ink relative">Draw</div>
                <div id="seg-end" class="bg-pop-blue/70 flex items-center justify-center truncate px-1">Reveal</div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] font-mono font-bold text-gray-600">
                <span id="timeline-breakdown">Pick: 15s &middot; Prep: 3s &middot; Draw: 60s &middot; End: 8s</span>
                <span id="timeline-hints-summary">Hints at 30s &amp; 45s</span>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Match & Turn Phase Durations -->
        <div class="studio-card p-6 space-y-4">
            <div class="border-b border-gray-200 pb-3">
                <h2 class="text-base font-bold">Match &amp; Phase Durations (Seconds)</h2>
                <p class="text-xs text-gray-500 font-medium">Control turn bounds allowed in rooms and durations for every phase transition.</p>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 gap-3.5">
                <div>
                    <label for="default_round_duration" class="block text-xs font-bold mb-1">Default Draw (s)</label>
                    <input type="number" id="default_round_duration" name="default_round_duration" min="10" max="600"
                           value="{{ old('default_round_duration', $settings['default_round_duration'] ?? '60') }}"
                           oninput="updateTimingTimeline()" class="studio-input w-full px-3 py-2 font-mono text-sm font-bold tabular-nums">
                </div>
                <div>
                    <label for="min_round_duration" class="block text-xs font-bold mb-1">Min Allowed (s)</label>
                    <input type="number" id="min_round_duration" name="min_round_duration" min="10" max="120"
                           value="{{ old('min_round_duration', $settings['min_round_duration'] ?? '15') }}"
                           class="studio-input w-full px-3 py-2 font-mono text-sm font-bold tabular-nums">
                </div>
                <div>
                    <label for="max_round_duration" class="block text-xs font-bold mb-1">Max Allowed (s)</label>
                    <input type="number" id="max_round_duration" name="max_round_duration" min="30" max="600"
                           value="{{ old('max_round_duration', $settings['max_round_duration'] ?? '300') }}"
                           class="studio-input w-full px-3 py-2 font-mono text-sm font-bold tabular-nums">
                </div>

                <div>
                    <label for="choosing_duration" class="block text-xs font-bold mb-1">Word Pick Window (s)</label>
                    <input type="number" id="choosing_duration" name="choosing_duration" min="5" max="90"
                           value="{{ old('choosing_duration', $settings['choosing_duration'] ?? '15') }}"
                           oninput="updateTimingTimeline()" class="studio-input w-full px-3 py-2 font-mono text-sm font-bold tabular-nums">
                </div>
                <div>
                    <label for="countdown_duration" class="block text-xs font-bold mb-1">Get Ready Prep (0–15s)</label>
                    <input type="number" id="countdown_duration" name="countdown_duration" min="0" max="15"
                           value="{{ old('countdown_duration', $settings['countdown_duration'] ?? '3') }}"
                           oninput="updateTimingTimeline()" class="studio-input w-full px-3 py-2 font-mono text-sm font-bold tabular-nums">
                </div>
                <div>
                    <label for="round_end_duration" class="block text-xs font-bold mb-1">Reveal Pause (s)</label>
                    <input type="number" id="round_end_duration" name="round_end_duration" min="3" max="45"
                           value="{{ old('round_end_duration', $settings['round_end_duration'] ?? '8') }}"
                           oninput="updateTimingTimeline()" class="studio-input w-full px-3 py-2 font-mono text-sm font-bold tabular-nums">
                </div>
            </div>

            <div class="bg-paper border border-gray-300 rounded-xl p-3.5 grid grid-cols-1 sm:grid-cols-2 gap-4 items-center">
                <div>
                    <label for="countdown_warning_seconds" class="text-xs font-bold block">Final Warning Threshold (0–30s)</label>
                    <span class="text-[11px] text-gray-500 font-medium block mb-1.5">Highlights timer red and triggers warning ticks (`0` disables).</span>
                    <input type="number" id="countdown_warning_seconds" name="countdown_warning_seconds" min="0" max="30"
                           value="{{ old('countdown_warning_seconds', $settings['countdown_warning_seconds'] ?? '10') }}"
                           class="studio-input w-28 px-3 py-2 font-mono text-sm font-bold tabular-nums">
                </div>
                <div>
                    <label for="results_countdown_seconds" class="text-xs font-bold block">Results Auto-Return to Lobby (5–180s)</label>
                    <span class="text-[11px] text-gray-500 font-medium block mb-1.5">Synchronized countdown shown on podium before returning all players.</span>
                    <input type="number" id="results_countdown_seconds" name="results_countdown_seconds" min="5" max="180"
                           value="{{ old('results_countdown_seconds', $settings['results_countdown_seconds'] ?? '15') }}"
                           class="studio-input w-28 px-3 py-2 font-mono text-sm font-bold tabular-nums">
                </div>
            </div>
        </div>

        <!-- Hint Reveal Timing & Cooldowns -->
        <div class="studio-card p-6 space-y-4">
            <div class="border-b border-gray-200 pb-3">
                <h2 class="text-base font-bold">Hint Reveal Schedule &amp; Chat Cooldowns</h2>
                <p class="text-xs text-gray-500 font-medium">Configure when letter clues unlock during drawing and how often near-miss hints appear.</p>
            </div>

            <label class="flex items-center justify-between p-3 rounded-xl bg-pop-green/20 border-2 border-ink cursor-pointer">
                <div>
                    <div class="text-sm font-bold">Automatic Progressive Letter Hints</div>
                    <div class="text-[11px] text-gray-600 font-medium">Unmask hidden letters automatically at chosen elapsed percentages</div>
                </div>
                <input type="checkbox" name="hints_enabled" value="1" class="w-4 h-4 accent-ink"
                       {{ old('hints_enabled', ($settings['hints_enabled'] ?? '1') === '1') ? 'checked' : '' }}>
            </label>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label for="first_hint_percent" class="block text-xs font-bold mb-1">1st Hint Trigger (% Elapsed)</label>
                    <input type="number" id="first_hint_percent" name="first_hint_percent" min="10" max="90"
                           value="{{ old('first_hint_percent', $settings['first_hint_percent'] ?? '50') }}"
                           oninput="updateTimingTimeline()" class="studio-input w-full px-3 py-2 font-mono text-sm font-bold tabular-nums">
                </div>
                <div>
                    <label for="second_hint_percent" class="block text-xs font-bold mb-1">2nd Hint Trigger (% Elapsed)</label>
                    <input type="number" id="second_hint_percent" name="second_hint_percent" min="20" max="95"
                           value="{{ old('second_hint_percent', $settings['second_hint_percent'] ?? '75') }}"
                           oninput="updateTimingTimeline()" class="studio-input w-full px-3 py-2 font-mono text-sm font-bold tabular-nums">
                </div>
            </div>

            <div class="pt-1 space-y-3">
                <label class="flex items-center justify-between p-3 rounded-xl bg-paper border border-ink/30 cursor-pointer">
                    <span class="text-xs font-bold">Enable &ldquo;is so close!&rdquo; typo proximity alert</span>
                    <input type="checkbox" name="close_guess_hints_enabled" value="1" class="w-4 h-4 accent-ink"
                           {{ old('close_guess_hints_enabled', ($settings['close_guess_hints_enabled'] ?? '1') === '1') ? 'checked' : '' }}>
                </label>

                <div class="bg-paper border border-gray-300 rounded-xl p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <label for="close_guess_cooldown_seconds" class="text-xs font-bold block">&ldquo;Is So Close&rdquo; Hint Cooldown (2–60s)</label>
                        <span class="text-[11px] text-gray-500 font-medium">Minimum wait between close-guess alerts per player.</span>
                    </div>
                    <input type="number" id="close_guess_cooldown_seconds" name="close_guess_cooldown_seconds" min="2" max="60"
                           value="{{ old('close_guess_cooldown_seconds', $settings['close_guess_cooldown_seconds'] ?? '10') }}"
                           class="studio-input w-24 px-3 py-2 font-mono text-sm font-bold tabular-nums shrink-0">
                </div>
            </div>
        </div>
    </div>

    <!-- Heartbeats, Inactivity Timeouts & Server Cleanup Windows -->
    <div class="studio-card p-6 space-y-4">
        <div class="border-b border-gray-200 pb-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h2 class="text-base font-bold">Presence Timeouts &amp; Background Retention Timers</h2>
                <p class="text-xs text-gray-500 font-medium">Control active heartbeat windows, idle eviction delay, and automated room cleanup ages.</p>
            </div>
            <span class="font-mono text-[10px] font-bold px-2 py-0.5 rounded bg-gray-100 border border-ink self-start">Server Hygiene</span>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
            <div>
                <label for="player_timeout_seconds" class="block text-xs font-bold mb-1">Room Kick Idle (s)</label>
                <input type="number" id="player_timeout_seconds" name="player_timeout_seconds" min="15" max="600"
                       value="{{ old('player_timeout_seconds', $settings['player_timeout_seconds'] ?? '90') }}"
                       class="studio-input w-full px-3 py-2 font-mono text-sm font-bold tabular-nums">
            </div>
            <div>
                <label for="active_guesser_window_seconds" class="block text-xs font-bold mb-1">Guesser Active (s)</label>
                <input type="number" id="active_guesser_window_seconds" name="active_guesser_window_seconds" min="10" max="120"
                       value="{{ old('active_guesser_window_seconds', $settings['active_guesser_window_seconds'] ?? '35') }}"
                       class="studio-input w-full px-3 py-2 font-mono text-sm font-bold tabular-nums">
            </div>
            <div>
                <label for="stale_player_purge_seconds" class="block text-xs font-bold mb-1">Stale Evict (s)</label>
                <input type="number" id="stale_player_purge_seconds" name="stale_player_purge_seconds" min="60" max="1800"
                       value="{{ old('stale_player_purge_seconds', $settings['stale_player_purge_seconds'] ?? '180') }}"
                       class="studio-input w-full px-3 py-2 font-mono text-sm font-bold tabular-nums">
            </div>
            <div>
                <label for="cleanup_player_minutes" class="block text-xs font-bold mb-1">GC Players (min)</label>
                <input type="number" id="cleanup_player_minutes" name="cleanup_player_minutes" min="5" max="1440"
                       value="{{ old('cleanup_player_minutes', $settings['cleanup_player_minutes'] ?? '30') }}"
                       class="studio-input w-full px-3 py-2 font-mono text-sm font-bold tabular-nums">
            </div>
            <div>
                <label for="cleanup_empty_room_hours" class="block text-xs font-bold mb-1">Empty Rooms (h)</label>
                <input type="number" id="cleanup_empty_room_hours" name="cleanup_empty_room_hours" min="1" max="168"
                       value="{{ old('cleanup_empty_room_hours', $settings['cleanup_empty_room_hours'] ?? '1') }}"
                       class="studio-input w-full px-3 py-2 font-mono text-sm font-bold tabular-nums">
            </div>
            <div>
                <label for="cleanup_old_room_hours" class="block text-xs font-bold mb-1">Archive Rooms (h)</label>
                <input type="number" id="cleanup_old_room_hours" name="cleanup_old_room_hours" min="1" max="720"
                       value="{{ old('cleanup_old_room_hours', $settings['cleanup_old_room_hours'] ?? '24') }}"
                       class="studio-input w-full px-3 py-2 font-mono text-sm font-bold tabular-nums">
            </div>
        </div>
    </div>

    <div class="flex justify-end">
        <button type="submit" class="studio-btn bg-pop-yellow hover:bg-amber-300 px-8 py-3 text-sm sm:text-base font-bold">
            Save All Timing Settings
        </button>
    </div>
</form>

<script>
const TEMPO_PRESETS = {
    blitz: {
        default_round_duration: 30,
        min_round_duration: 10,
        max_round_duration: 120,
        choosing_duration: 8,
        countdown_duration: 2,
        round_end_duration: 5,
        results_countdown_seconds: 10,
        countdown_warning_seconds: 8,
        first_hint_percent: 40,
        second_hint_percent: 70,
        close_guess_cooldown_seconds: 6
    },
    classic: {
        default_round_duration: 60,
        min_round_duration: 15,
        max_round_duration: 300,
        choosing_duration: 15,
        countdown_duration: 3,
        round_end_duration: 8,
        results_countdown_seconds: 15,
        countdown_warning_seconds: 10,
        first_hint_percent: 50,
        second_hint_percent: 75,
        close_guess_cooldown_seconds: 10
    },
    studio: {
        default_round_duration: 120,
        min_round_duration: 30,
        max_round_duration: 600,
        choosing_duration: 25,
        countdown_duration: 5,
        round_end_duration: 12,
        results_countdown_seconds: 25,
        countdown_warning_seconds: 15,
        first_hint_percent: 55,
        second_hint_percent: 80,
        close_guess_cooldown_seconds: 12
    }
};

function applyTempoPreset(name) {
    const preset = TEMPO_PRESETS[name];
    if (!preset) return;
    Object.entries(preset).forEach(([id, val]) => {
        const el = document.getElementById(id);
        if (el) el.value = val;
    });
    updateTimingTimeline();
}

function intVal(id, fallback) {
    const el = document.getElementById(id);
    const n = el ? parseInt(el.value, 10) : NaN;
    return Number.isNaN(n) ? fallback : n;
}

function updateTimingTimeline() {
    const pick = Math.max(5, intVal('choosing_duration', 15));
    const prep = Math.max(0, intVal('countdown_duration', 3));
    const draw = Math.max(10, intVal('default_round_duration', 60));
    const end = Math.max(3, intVal('round_end_duration', 8));
    const h1 = Math.max(10, Math.min(90, intVal('first_hint_percent', 50)));
    const h2 = Math.max(h1 + 5, Math.min(95, intVal('second_hint_percent', 75)));

    const total = pick + prep + draw + end;
    const totalEl = document.getElementById('timeline-total-badge');
    if (totalEl) totalEl.textContent = `${total}s / turn`;

    const breakdownEl = document.getElementById('timeline-breakdown');
    if (breakdownEl) breakdownEl.textContent = `Pick: ${pick}s · Prep: ${prep}s · Draw: ${draw}s · Reveal: ${end}s`;

    const hintEl = document.getElementById('timeline-hints-summary');
    if (hintEl) hintEl.textContent = `Hints unlock at ${Math.round((draw * h1) / 100)}s & ${Math.round((draw * h2) / 100)}s`;

    const setSeg = (id, secs, label) => {
        const el = document.getElementById(id);
        if (!el) return;
        const pct = total > 0 ? (secs / total) * 100 : 0;
        el.style.width = `${pct}%`;
        el.style.display = secs <= 0 ? 'none' : 'flex';
        el.textContent = secs > 0 ? `${label} (${secs}s)` : '';
    };

    setSeg('seg-choose', pick, 'Pick');
    setSeg('seg-countdown', prep, 'Prep');
    setSeg('seg-draw', draw, 'Draw');
    setSeg('seg-end', end, 'End');
}

document.addEventListener('DOMContentLoaded', updateTimingTimeline);
</script>
@endsection
