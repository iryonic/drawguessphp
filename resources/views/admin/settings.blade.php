@extends('admin.layouts.app')

@section('title', 'Game Settings')
@section('page_title', 'Game Rules & Global Settings')
@section('page_subtitle', 'Control room caps, timers, scoring formulas, chat filters, cleanup thresholds, and maintenance mode')

@section('header_actions')
    <form method="POST" action="{{ route('admin.settings.reset') }}" data-confirm="Reset all game rules back to factory defaults?" data-confirm-title="Reset Settings" data-confirm-label="Reset Defaults">
        @csrf
        <button type="submit" class="studio-btn bg-white hover:bg-pop-red px-3.5 py-1.5 text-xs font-bold">
            Reset to Defaults
        </button>
    </form>
@endsection

@section('content')
    <form method="POST" action="{{ route('admin.settings.update') }}" class="space-y-6">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Branding, Banner & Maintenance Mode -->
            <div class="studio-card p-6 space-y-4">
                <div>
                    <h2 class="text-base font-bold">Platform Availability & Banner</h2>
                    <p class="text-xs text-gray-500">Global lobby announcement, site label, and maintenance gate</p>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Site Name</label>
                    <input type="text" name="site_name" required maxlength="60" value="{{ old('site_name', $settings['site_name']) }}" class="studio-input w-full px-3.5 py-2 text-sm font-bold">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Lobby Announcement Banner (optional)</label>
                    <input type="text" name="announcement_banner" maxlength="255" value="{{ old('announcement_banner', $settings['announcement_banner']) }}" placeholder="Leave blank to hide banner" class="studio-input w-full px-3.5 py-2 text-sm font-medium">
                </div>

                <label class="flex items-center justify-between p-3.5 rounded-xl bg-pop-red/20 border-2 border-ink cursor-pointer select-none">
                    <div>
                        <div class="text-sm font-bold">Maintenance Mode</div>
                        <div class="text-xs text-gray-700">Blocks creating/joining rooms and displays maintenance notice</div>
                    </div>
                    <input type="checkbox" name="maintenance_mode" value="1" class="w-5 h-5 accent-ink" {{ ($settings['maintenance_mode'] ?? '0') === '1' ? 'checked' : '' }}>
                </label>

                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Maintenance Notice Text</label>
                    <input type="text" name="maintenance_message" maxlength="255" value="{{ old('maintenance_message', $settings['maintenance_message']) }}" class="studio-input w-full px-3.5 py-2 text-sm font-medium">
                </div>
            </div>

            <!-- Room Limits & Defaults -->
            <div class="studio-card p-6 space-y-4">
                <div>
                    <h2 class="text-base font-bold">Room Limits & Creation Defaults</h2>
                    <p class="text-xs text-gray-500">Control global capacity caps and pre-selected create room values</p>
                </div>

                <label class="flex items-center justify-between p-3.5 rounded-xl bg-paper border-2 border-ink cursor-pointer select-none">
                    <div>
                        <div class="text-sm font-bold">Allow New Room Creation</div>
                        <div class="text-xs text-gray-600">When disabled, players cannot create new Private or Public rooms (existing rooms continue)</div>
                    </div>
                    <input type="checkbox" name="allow_room_creation" value="1" class="w-5 h-5 accent-ink" {{ ($settings['allow_room_creation'] ?? '1') === '1' ? 'checked' : '' }}>
                </label>

                <label class="flex items-center justify-between p-3.5 rounded-xl bg-pop-green/20 border-2 border-ink cursor-pointer select-none">
                    <div>
                        <div class="text-sm font-bold">Allow Public Rooms &amp; Quick Play</div>
                        <div class="text-xs text-gray-700">When disabled, hides Open Public Rooms &amp; Quick Play on the lobby and hides Room Visibility in Room Setup (new rooms stay Private)</div>
                    </div>
                    <input type="checkbox" name="allow_public_rooms" value="1" class="w-5 h-5 accent-ink" {{ ($settings['allow_public_rooms'] ?? '1') === '1' ? 'checked' : '' }}>
                </label>

                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Max Server Rooms</label>
                        <input type="number" name="max_rooms" min="1" max="5000" value="{{ old('max_rooms', $settings['max_rooms']) }}" class="studio-input w-full px-3 py-2 font-mono text-sm font-bold tabular-nums">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Max Players / Room (up to 40)</label>
                        <input type="number" name="max_players_limit" min="2" max="40" value="{{ old('max_players_limit', $settings['max_players_limit']) }}" class="studio-input w-full px-3 py-2 font-mono text-sm font-bold tabular-nums">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Max Rounds Limit</label>
                        <input type="number" name="max_rounds_limit" min="1" max="30" value="{{ old('max_rounds_limit', $settings['max_rounds_limit']) }}" class="studio-input w-full px-3 py-2 font-mono text-sm font-bold tabular-nums">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Default Rounds</label>
                        <input type="number" name="default_max_rounds" min="1" max="30" value="{{ old('default_max_rounds', $settings['default_max_rounds']) }}" class="studio-input w-full px-3 py-2 font-mono text-sm font-bold tabular-nums">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Default Turn Secs</label>
                        <input type="number" name="default_round_duration" min="15" max="300" value="{{ old('default_round_duration', $settings['default_round_duration']) }}" class="studio-input w-full px-3 py-2 font-mono text-sm font-bold tabular-nums">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Default Players Cap</label>
                        <input type="number" name="default_max_players" min="2" max="40" value="{{ old('default_max_players', $settings['default_max_players']) }}" class="studio-input w-full px-3 py-2 font-mono text-sm font-bold tabular-nums">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Minimum Players Required to Start Match (1–6)</label>
                        <input type="number" name="min_players_to_start" min="1" max="6" value="{{ old('min_players_to_start', $settings['min_players_to_start']) }}" class="studio-input w-full px-3 py-2 font-mono text-sm font-bold tabular-nums">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Default Word Difficulty</label>
                        @php $defDiff = old('default_word_difficulty', $settings['default_word_difficulty'] ?? 'mixed'); @endphp
                        <select name="default_word_difficulty" class="studio-input w-full px-3 py-2 text-sm font-bold bg-white">
                            <option value="mixed" {{ $defDiff === 'mixed' ? 'selected' : '' }}>Mixed (All words)</option>
                            <option value="easy" {{ $defDiff === 'easy' ? 'selected' : '' }}>Easy words only</option>
                            <option value="medium" {{ $defDiff === 'medium' ? 'selected' : '' }}>Medium words only</option>
                            <option value="hard" {{ $defDiff === 'hard' ? 'selected' : '' }}>Hard words only</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Turn Timers & Gameplay Features -->
            <div class="studio-card p-6 space-y-4">
                <div>
                    <h2 class="text-base font-bold">Turn Timers & Gameplay Features</h2>
                    <p class="text-xs text-gray-500">Phase durations, word choice count, hints, and reaction controls</p>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Word Pick (s)</label>
                        <input type="number" name="choosing_duration" min="5" max="60" value="{{ old('choosing_duration', $settings['choosing_duration']) }}" class="studio-input w-full px-3 py-2 font-mono text-sm font-bold tabular-nums">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Round End (s)</label>
                        <input type="number" name="round_end_duration" min="3" max="30" value="{{ old('round_end_duration', $settings['round_end_duration']) }}" class="studio-input w-full px-3 py-2 font-mono text-sm font-bold tabular-nums">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Results Return (s)</label>
                        <input type="number" name="results_countdown_seconds" min="5" max="180" value="{{ old('results_countdown_seconds', $settings['results_countdown_seconds'] ?? '15') }}" class="studio-input w-full px-3 py-2 font-mono text-sm font-bold tabular-nums">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Word Choices</label>
                        <input type="number" name="word_options_count" min="1" max="6" value="{{ old('word_options_count', $settings['word_options_count']) }}" class="studio-input w-full px-3 py-2 font-mono text-sm font-bold tabular-nums">
                    </div>
                </div>

                <div class="space-y-2.5 pt-2">
                    <label class="flex items-center justify-between p-3 rounded-xl bg-paper border border-ink/30 cursor-pointer">
                        <span class="text-sm font-semibold">Reveal letter hints at {{ $settings['first_hint_percent'] ?? 50 }}% &amp; {{ $settings['second_hint_percent'] ?? 75 }}% time elapsed</span>
                        <input type="checkbox" name="hints_enabled" value="1" class="w-4 h-4 accent-ink" {{ ($settings['hints_enabled'] ?? '1') === '1' ? 'checked' : '' }}>
                    </label>
                    <label class="flex items-center justify-between p-3 rounded-xl bg-paper border border-ink/30 cursor-pointer">
                        <span class="text-sm font-semibold">Show "is so close!" hint on near-miss guesses</span>
                        <input type="checkbox" name="close_guess_hints_enabled" value="1" class="w-4 h-4 accent-ink" {{ ($settings['close_guess_hints_enabled'] ?? '1') === '1' ? 'checked' : '' }}>
                    </label>
                    <label class="flex items-center justify-between p-3 rounded-xl bg-paper border border-ink/30 cursor-pointer">
                        <span class="text-sm font-semibold">Allow live emoji reactions during rounds</span>
                        <input type="checkbox" name="reactions_enabled" value="1" class="w-4 h-4 accent-ink" {{ ($settings['reactions_enabled'] ?? '1') === '1' ? 'checked' : '' }}>
                    </label>
                    <label class="flex items-center justify-between gap-3 p-3 rounded-xl bg-pop-orange/20 border-2 border-ink cursor-pointer">
                        <div>
                            <div class="text-sm font-bold">Enable Host &ldquo;Skip Turn&rdquo; Button</div>
                            <div class="text-[11px] text-gray-700 font-medium">When disabled, Skip Turn is hidden and blocked server-side for all players</div>
                        </div>
                        <input type="checkbox" name="skip_turn_enabled" value="1" class="w-4 h-4 accent-ink shrink-0" {{ ($settings['skip_turn_enabled'] ?? '1') === '1' ? 'checked' : '' }}>
                    </label>
                    <label class="flex items-center justify-between gap-3 p-3 rounded-xl bg-pop-yellow/25 border-2 border-ink cursor-pointer">
                        <div>
                            <div class="text-sm font-bold">Result Screen Celebratory Music</div>
                            <div class="text-[11px] text-gray-700 font-medium">Plays automatically for all players on the podium (no individual mute)</div>
                        </div>
                        <input type="checkbox" name="results_music_enabled" value="1" class="w-4 h-4 accent-ink shrink-0" {{ ($settings['results_music_enabled'] ?? '1') === '1' ? 'checked' : '' }}>
                    </label>
                    <div class="p-3 rounded-xl bg-paper border border-ink/30 space-y-1.5">
                        <label for="chat_sfx_mode" class="block text-sm font-bold">Chat Message Sound Effect</label>
                        @php $chatSfxMode = old('chat_sfx_mode', $settings['chat_sfx_mode'] ?? 'enabled'); @endphp
                        <select id="chat_sfx_mode" name="chat_sfx_mode" class="studio-input w-full px-3 py-2 text-xs font-bold bg-white">
                            <option value="enabled" {{ $chatSfxMode === 'enabled' ? 'selected' : '' }}>Enabled — Play subtle sound on chat messages &amp; show chat toggle</option>
                            <option value="disabled" {{ $chatSfxMode === 'disabled' ? 'selected' : '' }}>Disabled — Mute chat message sound for all players (show disabled)</option>
                            <option value="hidden" {{ $chatSfxMode === 'hidden' ? 'selected' : '' }}>Hidden — Disable &amp; completely hide chat sound controls for all players</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Scoring Economy -->
            <div class="studio-card p-6 space-y-4">
                <div>
                    <h2 class="text-base font-bold">Scoring & Rewards Formula</h2>
                    <p class="text-xs text-gray-500">Tune speed points, placement bonuses, hint penalties, and drawer rewards</p>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Base Speed Pts</label>
                        <input type="number" name="guess_base_score" min="1" max="500" value="{{ old('guess_base_score', $settings['guess_base_score']) }}" class="studio-input w-full px-3 py-2 font-mono text-sm font-bold tabular-nums">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Minimum Pts</label>
                        <input type="number" name="guess_min_score" min="1" max="100" value="{{ old('guess_min_score', $settings['guess_min_score']) }}" class="studio-input w-full px-3 py-2 font-mono text-sm font-bold tabular-nums">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Hint Penalty</label>
                        <input type="number" name="hint_penalty" min="0" max="100" value="{{ old('hint_penalty', $settings['hint_penalty']) }}" class="studio-input w-full px-3 py-2 font-mono text-sm font-bold tabular-nums">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">1st Guess Bonus</label>
                        <input type="number" name="first_guess_bonus" min="0" max="200" value="{{ old('first_guess_bonus', $settings['first_guess_bonus']) }}" class="studio-input w-full px-3 py-2 font-mono text-sm font-bold tabular-nums">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">2nd Guess Bonus</label>
                        <input type="number" name="second_guess_bonus" min="0" max="200" value="{{ old('second_guess_bonus', $settings['second_guess_bonus']) }}" class="studio-input w-full px-3 py-2 font-mono text-sm font-bold tabular-nums">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">3rd Guess Bonus</label>
                        <input type="number" name="third_guess_bonus" min="0" max="200" value="{{ old('third_guess_bonus', $settings['third_guess_bonus']) }}" class="studio-input w-full px-3 py-2 font-mono text-sm font-bold tabular-nums">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Drawer Reward per Correct Guesser</label>
                    <input type="number" name="drawer_bonus_per_guess" min="0" max="200" value="{{ old('drawer_bonus_per_guess', $settings['drawer_bonus_per_guess']) }}" class="studio-input w-full px-3 py-2 font-mono text-sm font-bold tabular-nums">
                </div>
            </div>

            <!-- Profanity Filter -->
            <div class="studio-card p-6 space-y-4">
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <h2 class="text-base font-bold">Chat & Nickname Moderation Filter</h2>
                        <p class="text-xs text-gray-500">Reject restricted nicknames and mask matching words in chat</p>
                    </div>
                    <input type="checkbox" name="profanity_filter_enabled" value="1" class="w-5 h-5 accent-ink shrink-0" {{ ($settings['profanity_filter_enabled'] ?? '1') === '1' ? 'checked' : '' }}>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Blocked Terms (comma or newline separated)</label>
                    <textarea name="blocked_words" rows="4" placeholder="badword1, badword2..." class="studio-input w-full p-3 font-mono text-xs resize-y">{{ old('blocked_words', $settings['blocked_words']) }}</textarea>
                </div>
            </div>

            <!-- Inactivity & Cleanup Windows -->
            <div class="studio-card p-6 space-y-4">
                <div>
                    <h2 class="text-base font-bold">Timeouts & Auto-Cleanup Windows</h2>
                    <p class="text-xs text-gray-500">Controls when idle players are kicked and stale rooms purged</p>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">In-Game Kick Timeout (s)</label>
                        <input type="number" name="player_timeout_seconds" min="15" max="600" value="{{ old('player_timeout_seconds', $settings['player_timeout_seconds']) }}" class="studio-input w-full px-3 py-2 font-mono text-sm font-bold tabular-nums">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Sweep Idle Players (min)</label>
                        <input type="number" name="cleanup_player_minutes" min="5" max="1440" value="{{ old('cleanup_player_minutes', $settings['cleanup_player_minutes']) }}" class="studio-input w-full px-3 py-2 font-mono text-sm font-bold tabular-nums">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Empty Room Max Age (h)</label>
                        <input type="number" name="cleanup_empty_room_hours" min="1" max="168" value="{{ old('cleanup_empty_room_hours', $settings['cleanup_empty_room_hours']) }}" class="studio-input w-full px-3 py-2 font-mono text-sm font-bold tabular-nums">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Archive Old Rooms After (h)</label>
                        <input type="number" name="cleanup_old_room_hours" min="1" max="720" value="{{ old('cleanup_old_room_hours', $settings['cleanup_old_room_hours']) }}" class="studio-input w-full px-3 py-2 font-mono text-sm font-bold tabular-nums">
                    </div>
                </div>
            </div>
        </div>

        <div class="flex justify-end">
            <button type="submit" class="studio-btn bg-pop-yellow hover:bg-yellow-300 text-ink px-8 py-3.5 text-base font-bold">
                Save All Game Settings
            </button>
        </div>
    </form>
@endsection
