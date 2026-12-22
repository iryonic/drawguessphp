@php
    $defRounds = (int) ($settings['default_max_rounds'] ?? 3);
    $defDuration = (int) ($settings['default_round_duration'] ?? 60);
    $maxPlayersCap = max(2, min(40, (int) ($settings['max_players_limit'] ?? 10)));
    $maxRoundsCap = max(1, min(50, (int) ($settings['max_rounds_limit'] ?? 20)));
    $defPlayers = min($maxPlayersCap, max(2, (int) ($settings['default_max_players'] ?? 8)));
    $defDifficulty = (string) ($settings['default_word_difficulty'] ?? 'mixed');

    $minDurationCap = max(10, min(120, (int) ($settings['min_round_duration'] ?? 15)));
    $maxDurationCap = max($minDurationCap + 15, min(600, (int) ($settings['max_round_duration'] ?? 300)));
    $roundChoices = \App\Models\Setting::presetNumbers('lobby_round_options', 1, $maxRoundsCap, [2, 3, 5, 8]);
    $durationChoices = \App\Models\Setting::presetNumbers('lobby_duration_options', $minDurationCap, $maxDurationCap, [30, 60, 90, 120]);
    $defaultRoundSelection = in_array($defRounds, $roundChoices, true) ? $defRounds : ($roundChoices[0] ?? 3);
    $defaultDurationSelection = in_array($defDuration, $durationChoices, true) ? $defDuration : ($durationChoices[0] ?? 60);
    $wordCategories = \App\Models\Word::categories();
    $allowPublicRooms = ($settings['allow_public_rooms'] ?? '1') === '1';
    $allowMidgameJoinGlobal = ($settings['allow_midgame_join'] ?? '1') === '1';

    $rawPresets = $maxPlayersCap <= 10
        ? [4, 6, 8, $maxPlayersCap]
        : ($maxPlayersCap <= 20 ? [4, 8, 12, $maxPlayersCap] : [4, 8, 20, $maxPlayersCap]);

    $playerChoices = collect($rawPresets)
        ->filter(static fn (int $n): bool => $n >= 2 && $n <= $maxPlayersCap)
        ->unique()
        ->sort()
        ->values();
@endphp
<!-- Create Room Modal -->
<div id="create-modal" onclick="handleModalBackdropClick(event)"
    class="fixed inset-0 z-50 flex items-center justify-center hidden opacity-0 transition-opacity duration-200 p-3 sm:p-5 bg-black/40 backdrop-blur-[4px] overflow-y-auto">
    <div id="create-modal-content"
        class="fun-card max-w-md w-full p-5 sm:p-7 bg-white transform translate-y-4 scale-95 transition-all duration-200 max-h-[92dvh] overflow-y-auto my-auto">

        <div class="flex justify-between items-center mb-5 border-b-[3px] border-ink pb-3.5">
            <div>
                <h2 class="text-xl sm:text-2xl font-black text-ink uppercase tracking-tight">
                    <span class="marker-highlight">{{ $settings['cms_create_modal_title'] ?? 'Room Setup' }}</span>
                </h2>
                <p class="text-[11px] font-bold text-ink/50 mt-0.5">{{ $settings['cms_create_modal_subtitle'] ?? 'Customize rounds, timer, word pool & capacity' }}</p>
            </div>
            <button type="button" onclick="closeCreateModal()" aria-label="Close modal"
                class="w-9 h-9 rounded-xl border-2 border-ink bg-paper hover:bg-pop-red font-black text-lg flex items-center justify-center transition-colors shrink-0">
                &times;
            </button>
        </div>

        <div class="space-y-5">
            @if($allowPublicRooms)
                <!-- Room Visibility & Name -->
                <div id="crs-visibility-section" class="space-y-2">
                    <label class="block text-[11px] font-black text-ink/70 uppercase tracking-wider px-0.5">Room Visibility</label>
                    <div class="grid grid-cols-2 gap-2">
                        <button type="button" onclick="setRoomVisibility('0')" class="modal-vis-opt btn-pop py-2 px-3 rounded-xl font-black border-2 text-xs flex items-center justify-center gap-1.5" data-val="0" data-active-bg="bg-pop-yellow">
                            <x-icon name="lock" class="w-3.5 h-3.5 shrink-0" />
                            <span>Private (Invite Only)</span>
                        </button>
                        <button type="button" onclick="setRoomVisibility('1')" class="modal-vis-opt btn-pop py-2 px-3 rounded-xl font-black border-2 text-xs flex items-center justify-center gap-1.5" data-val="1" data-active-bg="bg-pop-green">
                            <x-icon name="globe" class="w-3.5 h-3.5 shrink-0" />
                            <span>Public (Open Lobby)</span>
                        </button>
                    </div>
                    <div id="crs-room-name-wrap" class="hidden pt-1">
                        <input type="text" id="crs-room-name" maxlength="60" placeholder="Optional room title (e.g. Friday Sketch Party)"
                            class="w-full font-bold text-xs sm:text-sm bg-paper border-2 border-ink rounded-xl px-3.5 py-2 focus:outline-none focus:bg-white">
                    </div>
                </div>
            @endif
            <input type="hidden" id="crs-is-public" value="0">

            @if($allowMidgameJoinGlobal)
                <!-- Mid-Game Joining Policy -->
                <div id="crs-midgame-section" class="space-y-2">
                    <label class="block text-[11px] font-black text-ink/70 uppercase tracking-wider px-0.5">Mid-Game Joining</label>
                    <div class="grid grid-cols-2 gap-2">
                        <button type="button" onclick="setMidgameJoin('1')" class="modal-midgame-opt btn-pop py-2 px-3 rounded-xl font-black border-2 text-xs flex items-center justify-center gap-1.5" data-val="1" data-active-bg="bg-pop-green">
                            <x-icon name="users" class="w-3.5 h-3.5 shrink-0" />
                            <span>Open Mid-Game</span>
                        </button>
                        <button type="button" onclick="setMidgameJoin('0')" class="modal-midgame-opt btn-pop py-2 px-3 rounded-xl font-black border-2 text-xs flex items-center justify-center gap-1.5" data-val="0" data-active-bg="bg-pop-yellow">
                            <x-icon name="lock" class="w-3.5 h-3.5 shrink-0" />
                            <span>Lock Once Started</span>
                        </button>
                    </div>
                </div>
            @endif
            <input type="hidden" id="crs-allow-midgame" value="{{ $allowMidgameJoinGlobal ? '1' : '0' }}">

            <!-- Word Difficulty Mode -->
            <div class="space-y-2">
                <div class="flex items-center justify-between px-0.5">
                    <label class="text-[11px] font-black text-ink/70 uppercase tracking-wider">Word Difficulty</label>
                    <span id="crs-diff-badge" class="font-mono text-[10px] font-bold bg-pop-yellow px-2 py-0.5 rounded border border-ink uppercase">{{ $defDifficulty }}</span>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                    <button type="button" onclick="setDifficulty('mixed')" class="modal-diff-opt btn-pop py-2 px-2 rounded-xl font-black border-2 text-xs flex flex-col items-center gap-1" data-val="mixed" data-active-bg="bg-pop-yellow">
                        <x-icon name="shuffle" class="w-4 h-4 shrink-0" />
                        <span>Mixed</span>
                    </button>
                    <button type="button" onclick="setDifficulty('easy')" class="modal-diff-opt btn-pop py-2 px-2 rounded-xl font-black border-2 text-xs flex flex-col items-center gap-1" data-val="easy" data-active-bg="bg-pop-green">
                        <x-icon name="smile" class="w-4 h-4 shrink-0" />
                        <span>Easy</span>
                    </button>
                    <button type="button" onclick="setDifficulty('medium')" class="modal-diff-opt btn-pop py-2 px-2 rounded-xl font-black border-2 text-xs flex flex-col items-center gap-1" data-val="medium" data-active-bg="bg-pop-blue">
                        <x-icon name="target" class="w-4 h-4 shrink-0" />
                        <span>Medium</span>
                    </button>
                    <button type="button" onclick="setDifficulty('hard')" class="modal-diff-opt btn-pop py-2 px-2 rounded-xl font-black border-2 text-xs flex flex-col items-center gap-1" data-val="hard" data-active-bg="bg-pop-pink">
                        <x-icon name="flame" class="w-4 h-4 shrink-0" />
                        <span>Hard</span>
                    </button>
                </div>
                <p id="crs-diff-hint" class="text-[11px] font-bold text-ink/55 px-0.5"></p>
                <input type="hidden" id="crs-difficulty" value="{{ $defDifficulty }}">
            </div>

            <!-- Word Category & Custom Party Words -->
            <div class="space-y-2">
                <div class="flex items-center justify-between gap-2 px-0.5">
                    <label for="crs-category" class="text-[11px] font-black text-ink/70 uppercase tracking-wider">Topic Category</label>
                    <button type="button" onclick="toggleCustomWordsBox()" class="text-[11px] font-black text-ink underline hover:text-ink/70">
                        + Custom Party Words
                    </button>
                </div>
                <select id="crs-category" onchange="updateOptionStyles()" class="w-full font-bold text-xs sm:text-sm bg-paper border-2 border-ink rounded-xl px-3 py-2 focus:outline-none">
                    <option value="all">All Topics (Mixed Categories)</option>
                    @foreach($wordCategories as $catSlug => $catLabel)
                        <option value="{{ $catSlug }}">{{ $catLabel }}</option>
                    @endforeach
                </select>
                <div id="crs-custom-wrap" class="hidden space-y-1 pt-1">
                    <textarea id="crs-custom-words" rows="2" maxlength="2000" oninput="updateOptionStyles()"
                        placeholder="Add custom words separated by commas or new lines (e.g. Inside Joke, Pizza Night, Golden Retriever)..."
                        class="w-full font-semibold text-xs bg-paper border-2 border-ink rounded-xl px-3 py-2 focus:outline-none focus:bg-white"></textarea>
                    <p class="text-[10px] font-bold text-ink/50 px-0.5">Custom prompts appear first and never repeat inside your match.</p>
                </div>
            </div>

            <!-- Round Count -->
            <div class="space-y-2">
                <label class="block text-[11px] font-black text-ink/70 uppercase tracking-wider px-0.5">Total Rounds</label>
                <div class="grid grid-cols-{{ max(2, min(4, count($roundChoices))) }} gap-2">
                    @foreach($roundChoices as $rOpt)
                        <button type="button" onclick="setRounds({{ $rOpt }})" class="modal-opt btn-pop py-2 sm:py-2.5 rounded-xl font-black border-2 text-xs sm:text-sm" data-val="{{ $rOpt }}">{{ $rOpt }}</button>
                    @endforeach
                </div>
                <input type="hidden" id="crs-rounds" value="{{ $defaultRoundSelection }}">
            </div>

            <!-- Turn Timer -->
            <div class="space-y-2">
                <label class="block text-[11px] font-black text-ink/70 uppercase tracking-wider px-0.5">Seconds per Turn</label>
                <div class="grid grid-cols-{{ max(2, min(4, count($durationChoices))) }} gap-2">
                    @foreach($durationChoices as $sec)
                        @php $secLabel = ($sec >= 60 && $sec % 60 === 0) ? ((int) ($sec / 60)).'m' : $sec.'s'; @endphp
                        <button type="button" onclick="setTime({{ $sec }})" class="modal-time-opt btn-pop py-2 sm:py-2.5 rounded-xl font-black border-2 text-xs sm:text-sm" data-val="{{ $sec }}">{{ $secLabel }}</button>
                    @endforeach
                </div>
                <input type="hidden" id="crs-time" value="{{ $defaultDurationSelection }}">
            </div>

            <!-- Max Players (Supports up to 40) -->
            <div class="space-y-2">
                <div class="flex items-center justify-between gap-2 px-0.5">
                    <label for="crs-players-custom" class="text-[11px] font-black text-ink/70 uppercase tracking-wider">Max Players (2–{{ $maxPlayersCap }})</label>
                    <input type="number" id="crs-players-custom" min="2" max="{{ $maxPlayersCap }}" value="{{ $defPlayers }}"
                        oninput="setMaxPlayers(this.value, true)"
                        class="w-16 text-center font-mono text-xs font-black bg-paper border-2 border-ink rounded-lg py-1 focus:outline-none">
                </div>
                <div class="grid grid-cols-{{ max(2, min(4, $playerChoices->count())) }} gap-2">
                    @foreach($playerChoices as $pOpt)
                        <button type="button" onclick="setMaxPlayers({{ $pOpt }})" class="modal-players-opt btn-pop py-2 sm:py-2.5 rounded-xl font-black border-2 text-xs sm:text-sm" data-val="{{ $pOpt }}">{{ $pOpt }}</button>
                    @endforeach
                </div>
                <input type="hidden" id="crs-players" value="{{ $defPlayers }}">
            </div>

            <!-- Live Config Summary -->
            <div id="crs-summary" class="bg-paper border-2 border-ink/20 rounded-xl px-3.5 py-2 font-mono text-[11px] font-bold text-ink/75 text-center"></div>
        </div>

        <div class="mt-6">
            <button type="button" id="confirm-create-btn" onclick="confirmCreateRoom()"
                class="w-full btn-pop py-3.5 sm:py-4 rounded-xl sm:rounded-2xl bg-pop-green hover:bg-green-300 text-ink font-black text-base sm:text-lg uppercase tracking-wider shadow-[5px_5px_0px_#1e1e1e] flex items-center justify-center gap-2">
                <span>Create &amp; Enter Room</span>
                <x-icon name="rocket" class="w-5 h-5 shrink-0" />
            </button>
        </div>
    </div>
</div>

<script>
    const modal = document.getElementById('create-modal');
    const modalContent = document.getElementById('create-modal-content');
    const MAX_PLAYERS_CAP = {{ $maxPlayersCap }};
    const PUBLIC_ROOMS_ENABLED = @json($allowPublicRooms);
    const MIDGAME_JOIN_ENABLED = @json($allowMidgameJoinGlobal);
    const difficultyDescriptions = {
        mixed: 'Draws from Easy, Medium, and Hard words at random.',
        easy: 'Easy words only — great for quick casual warmups.',
        medium: 'Medium words only — balanced everyday prompts.',
        hard: 'Hard words only — challenging sketches for pros.'
    };

    function openCreateModal() {
        const username = document.getElementById('username').value.trim();
        if (!username) {
            showError('Wait! Give us a nickname first.');
            document.getElementById('username')?.focus();
            return;
        }
        modal.classList.remove('hidden');
        requestAnimationFrame(() => {
            modal.classList.remove('opacity-0');
            modalContent.classList.remove('translate-y-4', 'scale-95');
            modalContent.classList.add('translate-y-0', 'scale-100');
        });
    }

    function closeCreateModal() {
        modal.classList.add('opacity-0');
        modalContent.classList.add('translate-y-4', 'scale-95');
        modalContent.classList.remove('translate-y-0', 'scale-100');
        setTimeout(() => modal.classList.add('hidden'), 200);
    }

    function handleModalBackdropClick(e) {
        if (e.target === modal) {
            closeCreateModal();
        }
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && modal && !modal.classList.contains('hidden')) {
            closeCreateModal();
        }
    });

    function setRounds(v) {
        document.getElementById('crs-rounds').value = v;
        updateOptionStyles();
        try { sfx.play('pop'); } catch (e) {}
    }

    function setTime(v) {
        document.getElementById('crs-time').value = v;
        updateOptionStyles();
        try { sfx.play('pop'); } catch (e) {}
    }

    function setDifficulty(v) {
        document.getElementById('crs-difficulty').value = v;
        updateOptionStyles();
        try { sfx.play('pop'); } catch (e) {}
    }

    function setRoomVisibility(v) {
        document.getElementById('crs-is-public').value = v;
        const nameWrap = document.getElementById('crs-room-name-wrap');
        if (nameWrap) {
            nameWrap.classList.toggle('hidden', String(v) !== '1');
        }
        updateOptionStyles();
        try { sfx.play('pop'); } catch (e) {}
    }

    function setMidgameJoin(v) {
        const el = document.getElementById('crs-allow-midgame');
        if (el) el.value = String(v);
        updateOptionStyles();
        try { sfx.play('pop'); } catch (e) {}
    }

    function toggleCustomWordsBox() {
        const wrap = document.getElementById('crs-custom-wrap');
        if (!wrap) return;
        wrap.classList.toggle('hidden');
        if (!wrap.classList.contains('hidden')) {
            document.getElementById('crs-custom-words')?.focus();
        }
    }

    function setMaxPlayers(v, fromInput = false) {
        let parsed = parseInt(v, 10);
        if (Number.isNaN(parsed)) parsed = {{ $defPlayers }};
        parsed = Math.max(2, Math.min(MAX_PLAYERS_CAP, parsed));
        document.getElementById('crs-players').value = parsed;
        const customInput = document.getElementById('crs-players-custom');
        if (customInput && !fromInput) {
            customInput.value = parsed;
        }
        updateOptionStyles();
        if (!fromInput) {
            try { sfx.play('pop'); } catch (e) {}
        }
    }

    function styleSelectorGroup(selector, activeVal, defaultActiveBg) {
        document.querySelectorAll(selector).forEach(btn => {
            const isSelected = String(btn.dataset.val) === String(activeVal);
            const activeBg = btn.dataset.activeBg || defaultActiveBg;
            btn.classList.remove('bg-pop-purple', 'bg-pop-blue', 'bg-pop-green', 'bg-pop-yellow', 'bg-pop-pink', 'bg-pop-orange', 'bg-white', 'text-ink', 'text-gray-400', 'border-ink', 'border-gray-200', 'shadow-none', '-translate-y-0.5');
            if (isSelected) {
                btn.classList.add(activeBg, 'text-ink', 'border-ink', '-translate-y-0.5');
            } else {
                btn.classList.add('bg-white', 'text-gray-400', 'border-gray-200', 'shadow-none');
            }
        });
    }

    function updateOptionStyles() {
        const rounds = document.getElementById('crs-rounds').value;
        const time = document.getElementById('crs-time').value;
        const diff = document.getElementById('crs-difficulty').value || 'mixed';
        const players = document.getElementById('crs-players').value || '8';
        const isPublic = document.getElementById('crs-is-public')?.value === '1';
        const allowMidgame = document.getElementById('crs-allow-midgame')?.value === '1';
        const catEl = document.getElementById('crs-category');
        const catVal = catEl ? catEl.value : 'all';
        const customRaw = (document.getElementById('crs-custom-words')?.value || '').trim();

        styleSelectorGroup('.modal-opt', rounds, 'bg-pop-purple');
        styleSelectorGroup('.modal-time-opt', time, 'bg-pop-blue');
        styleSelectorGroup('.modal-players-opt', players, 'bg-pop-orange');
        styleSelectorGroup('.modal-diff-opt', diff, 'bg-pop-yellow');
        styleSelectorGroup('.modal-vis-opt', isPublic ? '1' : '0', 'bg-pop-yellow');
        styleSelectorGroup('.modal-midgame-opt', allowMidgame ? '1' : '0', 'bg-pop-green');

        const badgeEl = document.getElementById('crs-diff-badge');
        if (badgeEl) badgeEl.textContent = diff;

        const hintEl = document.getElementById('crs-diff-hint');
        if (hintEl) hintEl.textContent = difficultyDescriptions[diff] || difficultyDescriptions.mixed;

        const summaryEl = document.getElementById('crs-summary');
        if (summaryEl) {
            const diffLabel = diff.charAt(0).toUpperCase() + diff.slice(1);
            const catLabel = catVal !== 'all' && catEl ? ` · ${catEl.options[catEl.selectedIndex].text}` : '';
            const customTag = customRaw !== '' ? ' · +Custom' : '';
            const summaryParts = [];
            if (PUBLIC_ROOMS_ENABLED) {
                summaryParts.push(isPublic ? 'Public' : 'Private');
            }
            summaryParts.push(`${rounds} Rounds`, `${time}s`, `${diffLabel}${catLabel}${customTag}`, `Max ${players}`);
            summaryEl.textContent = summaryParts.join(' · ');
        }
    }

    updateOptionStyles();
</script>
