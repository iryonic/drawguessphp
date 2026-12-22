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

            <!-- Mid-Game / Late Join Rules -->
            <div class="studio-card p-6 space-y-4">
                <div>
                    <h2 class="text-base font-bold">Mid-Game / Late Join Controls</h2>
                    <p class="text-xs text-gray-500">Control whether new players can enter matches after gameplay starts, room eligibility, turn inclusion, and starting points</p>
                </div>

                <label class="flex items-center justify-between gap-3 p-3.5 rounded-xl bg-pop-blue/15 border-2 border-ink cursor-pointer select-none">
                    <div>
                        <div class="text-sm font-bold">Allow New Players to Join Mid-Game</div>
                        <div class="text-xs text-gray-700">When enabled, late joiners can enter active rounds with live canvas stroke catch-up &amp; chat history</div>
                    </div>
                    <input type="checkbox" name="allow_midgame_join" value="1" class="w-5 h-5 accent-ink shrink-0" {{ ($settings['allow_midgame_join'] ?? '1') === '1' ? 'checked' : '' }}>
                </label>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="midgame_join_visibility" class="block text-xs font-semibold text-gray-600 mb-1">Eligible Room Types</label>
                        @php $midVis = old('midgame_join_visibility', $settings['midgame_join_visibility'] ?? 'all'); @endphp
                        <select id="midgame_join_visibility" name="midgame_join_visibility" class="studio-input w-full px-3 py-2 text-xs font-bold bg-white">
                            <option value="all" {{ $midVis === 'all' ? 'selected' : '' }}>All Rooms (Public &amp; Private Invite)</option>
                            <option value="public_only" {{ $midVis === 'public_only' ? 'selected' : '' }}>Public Rooms Only</option>
                            <option value="private_only" {{ $midVis === 'private_only' ? 'selected' : '' }}>Private Invite-Code Rooms Only</option>
                        </select>
                    </div>
                    <div>
                        <label for="midgame_initial_score_mode" class="block text-xs font-semibold text-gray-600 mb-1">Late Joiner Starting Score</label>
                        @php $midScore = old('midgame_initial_score_mode', $settings['midgame_initial_score_mode'] ?? 'zero'); @endphp
                        <select id="midgame_initial_score_mode" name="midgame_initial_score_mode" class="studio-input w-full px-3 py-2 text-xs font-bold bg-white">
                            <option value="zero" {{ $midScore === 'zero' ? 'selected' : '' }}>0 Points (Standard Fresh Start)</option>
                            <option value="min_player" {{ $midScore === 'min_player' ? 'selected' : '' }}>Match Lowest Active Player Score</option>
                            <option value="half_avg" {{ $midScore === 'half_avg' ? 'selected' : '' }}>50% of Current Room Average Score</option>
                        </select>
                    </div>
                </div>

                <div class="space-y-2.5 pt-1">
                    <label class="flex items-center justify-between gap-3 p-3 rounded-xl bg-paper border border-ink/30 cursor-pointer">
                        <div>
                            <div class="text-sm font-semibold">Show Active Public Matches in Lobby Browser &amp; Quick Play</div>
                            <div class="text-[11px] text-gray-600">Allows solo visitors to discover and jump straight into live public matches with open slots</div>
                        </div>
                        <input type="checkbox" name="midgame_show_in_public_lobby" value="1" class="w-4 h-4 accent-ink shrink-0" {{ ($settings['midgame_show_in_public_lobby'] ?? '1') === '1' ? 'checked' : '' }}>
                    </label>
                    <label class="flex items-center justify-between gap-3 p-3 rounded-xl bg-paper border border-ink/30 cursor-pointer">
                        <div>
                            <div class="text-sm font-semibold">Allow Joining During the Final Round</div>
                            <div class="text-[11px] text-gray-600">When unchecked, rooms automatically lock late entries once the final round starts</div>
                        </div>
                        <input type="checkbox" name="midgame_allow_final_round" value="1" class="w-4 h-4 accent-ink shrink-0" {{ ($settings['midgame_allow_final_round'] ?? '1') === '1' ? 'checked' : '' }}>
                    </label>
                    <label class="flex items-center justify-between gap-3 p-3 rounded-xl bg-paper border border-ink/30 cursor-pointer">
                        <div>
                            <div class="text-sm font-semibold">Include Late Joiners in Drawing Turn Rotation</div>
                            <div class="text-[11px] text-gray-600">When unchecked, late joiners participate as Guess-Only until the next full match starts</div>
                        </div>
                        <input type="checkbox" name="midgame_allow_draw_turn" value="1" class="w-4 h-4 accent-ink shrink-0" {{ ($settings['midgame_allow_draw_turn'] ?? '1') === '1' ? 'checked' : '' }}>
                    </label>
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

            <!-- Live Audio / Voice Chat Controls -->
            @php
                $voiceScope = old('voice_chat_scope', $settings['voice_chat_scope'] ?? 'always');
                $voiceEnabled = session()->hasOldInput()
                    ? (bool) old('voice_chat_enabled') && $voiceScope !== 'disabled'
                    : (($settings['voice_chat_enabled'] ?? '1') === '1' && $voiceScope !== 'disabled');
            @endphp
            <div id="voice-controls-card" class="studio-card p-6 space-y-4 lg:col-span-2 {{ $voiceEnabled ? 'bg-pop-blue/10' : 'bg-pop-red/10' }}">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-ink/15 pb-3">
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="font-mono text-[10px] font-bold px-2 py-0.5 rounded bg-pop-green border border-ink">WEBRTC AUDIO CHAT</span>
                            <span id="voice-status-badge" class="font-mono text-[10px] font-bold px-2 py-0.5 rounded border border-ink {{ $voiceEnabled ? 'bg-pop-green text-ink' : 'bg-pop-red text-ink' }}">
                                {{ $voiceEnabled ? 'ENABLED' : 'DISABLED' }}
                            </span>
                            <h2 class="text-base font-bold">Player Voice / Audio Chat Controls</h2>
                        </div>
                        <p class="text-xs text-gray-600 font-medium mt-0.5">Enable or completely disable audio chat globally, or restrict voice to waiting lobbies or active games.</p>
                    </div>
                </div>

                <label class="flex items-center justify-between gap-3 p-3.5 rounded-xl bg-white border-2 border-ink cursor-pointer shadow-[2px_2px_0px_#1e1e1e]">
                    <div>
                        <div class="text-sm font-bold flex items-center gap-2">
                            <x-icon name="mic" class="w-4 h-4 shrink-0" />
                            <span>Enable Voice / Audio Chat for Players</span>
                        </div>
                        <div class="text-[11px] text-gray-600 font-medium mt-0.5">Uncheck to turn off voice chat across every room immediately and hide Voice buttons from all players</div>
                    </div>
                    <input type="checkbox" id="voice_chat_enabled" name="voice_chat_enabled" value="1" class="w-5 h-5 accent-ink shrink-0" {{ $voiceEnabled ? 'checked' : '' }}>
                </label>

                <div id="voice-options-grid" class="grid grid-cols-1 md:grid-cols-3 gap-4 items-start transition-opacity {{ $voiceEnabled ? '' : 'opacity-65' }}">
                    <div class="md:col-span-2 space-y-3">
                        <div>
                            <label for="voice_chat_scope" class="block text-xs font-bold text-ink mb-1">Where Can Players Use Audio Chat?</label>
                            <select id="voice_chat_scope" name="voice_chat_scope" class="studio-input w-full px-3.5 py-2.5 text-xs sm:text-sm font-bold bg-white">
                                <option value="always" {{ $voiceScope === 'always' ? 'selected' : '' }}>Main Game &amp; Waiting Lobby (Enabled Everywhere)</option>
                                <option value="lobby_only" {{ $voiceScope === 'lobby_only' ? 'selected' : '' }}>Waiting Lobby Only (Auto-disconnects when match starts)</option>
                                <option value="game_only" {{ $voiceScope === 'game_only' ? 'selected' : '' }}>Main Game Only (Locked in waiting lobby, unlocks on Start Game)</option>
                                <option value="disabled" {{ $voiceScope === 'disabled' ? 'selected' : '' }}>Disabled Everywhere (Blocked &amp; hidden for all players)</option>
                            </select>
                        </div>

                        <label class="flex items-center justify-between gap-3 p-3 rounded-xl bg-white border-2 border-ink cursor-pointer">
                            <div>
                                <div class="text-sm font-bold">Auto-Mute Active Drawer During Turns</div>
                                <div class="text-[11px] text-gray-600 font-medium">Prevents the drawer from speaking secret words over voice during Countdown &amp; Drawing</div>
                            </div>
                            <input type="checkbox" name="voice_mute_drawer" value="1" class="w-4 h-4 accent-ink shrink-0" {{ ($settings['voice_mute_drawer'] ?? '1') === '1' ? 'checked' : '' }}>
                        </label>

                        <div class="p-3.5 rounded-xl bg-pop-yellow/20 border-2 border-ink space-y-2.5">
                            <div class="flex items-center justify-between gap-3">
                                <div>
                                    <div class="text-sm font-bold">Speak-to-Guess (Hands-Free Voice Guessing)</div>
                                    <div class="text-[11px] text-gray-700 font-medium">Adds a mic dictation button next to chat so players can speak guesses instead of typing</div>
                                </div>
                                <input type="checkbox" name="voice_guess_enabled" value="1" class="w-4 h-4 accent-ink shrink-0" {{ ($settings['voice_guess_enabled'] ?? '1') === '1' ? 'checked' : '' }}>
                            </div>

                            <label class="flex items-center justify-between gap-3 pt-2 border-t border-ink/15 cursor-pointer">
                                <span class="text-xs font-semibold text-ink">Auto-submit final spoken phrase immediately (uncheck to place in input first)</span>
                                <input type="checkbox" name="voice_guess_auto_submit" value="1" class="w-4 h-4 accent-ink shrink-0" {{ ($settings['voice_guess_auto_submit'] ?? '1') === '1' ? 'checked' : '' }}>
                            </label>

                            <div>
                                <label for="voice_guess_lang" class="block text-xs font-bold text-ink mb-1">Speech Recognition Language</label>
                                @php $vgLang = old('voice_guess_lang', $settings['voice_guess_lang'] ?? 'en-US'); @endphp
                                <select id="voice_guess_lang" name="voice_guess_lang" class="studio-input w-full px-3 py-2 text-xs font-bold bg-white">
                                    @foreach(\App\Models\Setting::voiceGuessLanguages() as $langCode => $langLabel)
                                        <option value="{{ $langCode }}" {{ $vgLang === $langCode ? 'selected' : '' }}>{{ $langLabel }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-3">
                        <div>
                            <label for="voice_max_participants" class="block text-xs font-bold text-ink mb-1">Max Speakers per Room (2–40)</label>
                            <input type="number" id="voice_max_participants" name="voice_max_participants" min="2" max="40"
                                   value="{{ old('voice_max_participants', $settings['voice_max_participants'] ?? '12') }}"
                                   class="studio-input w-full px-3 py-2 font-mono text-sm font-bold tabular-nums bg-white">
                        </div>

                        <div>
                            <label for="voice_ice_servers_json" class="block text-xs font-bold text-ink mb-1">Custom STUN / TURN ICE Servers JSON (Optional)</label>
                            <textarea id="voice_ice_servers_json" name="voice_ice_servers_json" rows="3"
                                      placeholder='[{"urls":"turn:turn.example.com:3478","username":"u","credential":"p"}]'
                                      class="studio-input w-full p-2.5 font-mono text-[11px] bg-white resize-y">{{ old('voice_ice_servers_json', $settings['voice_ice_servers_json'] ?? '') }}</textarea>
                            <p class="text-[10px] text-gray-500 font-medium mt-1">Leave blank to use default public Google STUN servers.</p>
                        </div>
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

@push('scripts')
    <script>
        (function () {
            const toggle = document.getElementById('voice_chat_enabled');
            const scope = document.getElementById('voice_chat_scope');
            const badge = document.getElementById('voice-status-badge');
            const card = document.getElementById('voice-controls-card');
            const grid = document.getElementById('voice-options-grid');
            if (!toggle || !scope) return;

            function syncVoiceUi(enabled) {
                if (badge) {
                    badge.textContent = enabled ? 'ENABLED' : 'DISABLED';
                    badge.classList.toggle('bg-pop-green', enabled);
                    badge.classList.toggle('bg-pop-red', !enabled);
                }
                if (card) {
                    card.classList.toggle('bg-pop-blue/10', enabled);
                    card.classList.toggle('bg-pop-red/10', !enabled);
                }
                if (grid) {
                    grid.classList.toggle('opacity-65', !enabled);
                }
            }

            toggle.addEventListener('change', () => {
                if (toggle.checked && scope.value === 'disabled') {
                    scope.value = 'always';
                }
                syncVoiceUi(toggle.checked && scope.value !== 'disabled');
            });

            scope.addEventListener('change', () => {
                if (scope.value === 'disabled') {
                    toggle.checked = false;
                } else if (!toggle.checked) {
                    toggle.checked = true;
                }
                syncVoiceUi(toggle.checked && scope.value !== 'disabled');
            });
        })();
    </script>
@endpush
