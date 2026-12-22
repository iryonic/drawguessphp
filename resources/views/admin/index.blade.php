@extends('admin.layouts.app')

@section('title', 'Dashboard')
@section('page_title', 'Platform Dashboard')
@section('page_subtitle', 'Live telemetry, room activity, and system maintenance')

@section('header_actions')
    <a href="{{ route('admin.settings.index') }}" class="studio-btn bg-white hover:bg-pop-yellow px-3 py-1.5 text-xs font-bold inline-flex items-center gap-1.5">
        Game Settings
    </a>
@endsection

@section('content')
    <!-- KPI Row -->
    <div id="stats-grid" class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="studio-card p-5">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-semibold text-gray-500">Total Rooms</span>
                <span class="font-mono text-[11px] font-bold px-2 py-0.5 rounded bg-gray-100 border border-ink/20 tabular-nums">Cap {{ $settings['max_rooms'] ?? 100 }}</span>
            </div>
            <div class="text-3xl font-bold text-ink tabular-nums stat-val" data-stat="rooms">{{ $total_rooms }}</div>
            <div class="mt-2 text-xs text-gray-500 font-medium tabular-nums">
                <span class="stat-val" data-stat="lobby">{{ $lobby_rooms }}</span> waiting &middot; {{ $finished_rooms }} finished
            </div>
        </div>

        <div class="studio-card p-5 bg-pop-blue/15">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-semibold text-gray-700">Playing Now</span>
                <span class="w-2.5 h-2.5 rounded-full {{ $active_rooms > 0 ? 'bg-green-500' : 'bg-gray-300' }} border border-ink"></span>
            </div>
            <div class="text-3xl font-bold text-ink tabular-nums stat-val" data-stat="playing">{{ $active_rooms }}</div>
            <div class="mt-2 text-xs text-gray-600 font-medium tabular-nums">
                Active rounds right now
            </div>
        </div>

        <div class="studio-card p-5 bg-pop-pink/15">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-semibold text-gray-700">Players Online</span>
                <span class="font-mono text-[11px] font-bold px-2 py-0.5 rounded bg-white border border-ink/20 tabular-nums">
                    <span class="stat-val" data-stat="active_players">{{ $active_players }}</span> active
                </span>
            </div>
            <div class="text-3xl font-bold text-ink tabular-nums stat-val" data-stat="players">{{ $total_players }}</div>
            <div class="mt-2 text-xs text-gray-600 font-medium tabular-nums">
                {{ number_format($guesses_count) }} correct guesses logged
            </div>
        </div>

        <div class="studio-card p-5 bg-pop-yellow/25">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-semibold text-gray-700">Vocabulary</span>
                <span class="font-mono text-[11px] font-bold px-2 py-0.5 rounded bg-white border border-ink/20 tabular-nums">{{ $avatars_count }} avatars</span>
            </div>
            <div class="text-3xl font-bold text-ink tabular-nums stat-val" data-stat="words">{{ $total_words }}</div>
            <div class="mt-2 text-xs text-gray-600 font-medium tabular-nums">
                {{ number_format($strokes_count) }} strokes &middot; {{ number_format($messages_count) }} messages
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Left 2 Cols: Recent Rooms + Feedback -->
        <div class="lg:col-span-2 space-y-6">
            <div class="studio-card overflow-hidden">
                <div class="px-5 py-4 border-b-2 border-ink bg-paper flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-bold text-ink">Recent Rooms</h2>
                        <p class="text-xs text-gray-500">Latest game sessions across lobby, playing, and finished states</p>
                    </div>
                    <a href="{{ route('admin.rooms.index') }}" class="studio-btn bg-white hover:bg-pop-yellow px-3 py-1.5 text-xs font-bold shrink-0">
                        All Rooms &rarr;
                    </a>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead class="bg-gray-50 text-xs font-semibold text-gray-500 border-b-2 border-gray-200">
                            <tr>
                                <th class="px-5 py-3">Code</th>
                                <th class="px-5 py-3">Host</th>
                                <th class="px-5 py-3">Status</th>
                                <th class="px-5 py-3">Players</th>
                                <th class="px-5 py-3">Progress</th>
                                <th class="px-5 py-3 text-right">Manage</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 text-sm">
                            @forelse($rooms as $room)
                                @php
                                    $statusValue = $room->status->value;
                                    $cap = $room->max_players > 0 ? $room->max_players : 8;
                                    $badgeStyle = match ($statusValue) {
                                        'playing' => 'bg-pop-green text-ink border-ink',
                                        'lobby' => 'bg-pop-blue/40 text-ink border-ink',
                                        default => 'bg-gray-100 text-gray-600 border-gray-300',
                                    };
                                @endphp
                                <tr class="hover:bg-pop-yellow/10 transition-colors">
                                    <td class="px-5 py-3.5">
                                        <span class="font-mono font-bold text-xs bg-paper px-2.5 py-1 rounded border-2 border-ink">{{ $room->room_code }}</span>
                                    </td>
                                    <td class="px-5 py-3.5 font-semibold text-ink">
                                        {{ $room->host?->username ?? 'No host' }}
                                    </td>
                                    <td class="px-5 py-3.5">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold border {{ $badgeStyle }} capitalize">
                                            @if($statusValue === 'playing')
                                                <span class="w-1.5 h-1.5 rounded-full bg-green-700"></span>
                                            @endif
                                            {{ $statusValue }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5 font-mono text-xs font-bold tabular-nums">
                                        {{ $room->players_count }} / {{ $cap }}
                                    </td>
                                    <td class="px-5 py-3.5">
                                        <div class="font-mono text-[11px] font-bold text-gray-600 mb-1 tabular-nums">Round {{ $room->current_round }}/{{ $room->max_rounds }}</div>
                                        <div class="w-20 h-1.5 bg-gray-100 rounded-full overflow-hidden border border-ink/20">
                                            <div class="h-full bg-pop-pink" style="width: {{ min(100, ($room->current_round / max(1, $room->max_rounds)) * 100) }}%"></div>
                                        </div>
                                    </td>
                                    <td class="px-5 py-3.5 text-right">
                                        <a href="{{ route('admin.rooms.show', $room) }}" class="inline-flex items-center px-2.5 py-1 rounded-lg border-2 border-ink bg-white hover:bg-pop-yellow text-xs font-bold">
                                            Inspect
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-5 py-10 text-center text-sm text-gray-500 font-medium">
                                        No rooms found yet. Rooms created from the lobby appear here automatically.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Recent Feedback -->
            <div class="studio-card overflow-hidden">
                <div class="px-5 py-4 border-b-2 border-ink bg-paper flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-bold text-ink">Recent Feedback</h2>
                        <p class="text-xs text-gray-500 tabular-nums">{{ $total_feedbacks }} submission(s) &middot; {{ number_format($avg_rating, 1) }} avg stars</p>
                    </div>
                    <a href="{{ route('admin.feedbacks.index') }}" class="studio-btn bg-white hover:bg-pop-blue px-3 py-1.5 text-xs font-bold shrink-0">
                        Open Inbox &rarr;
                    </a>
                </div>
                <div class="divide-y divide-gray-100">
                    @forelse($recent_feedbacks as $fb)
                        <div class="px-5 py-3.5 flex items-start justify-between gap-4">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <span class="font-bold text-sm text-ink">{{ $fb->username ?: 'Anonymous' }}</span>
                                    <span class="font-mono text-[11px] text-gray-400">{{ $fb->created_at?->diffForHumans() }}</span>
                                </div>
                                <p class="text-xs text-gray-600 mt-1 line-clamp-2">{{ $fb->message }}</p>
                            </div>
                            <span class="font-mono text-xs font-bold px-2 py-0.5 rounded border border-ink bg-pop-yellow shrink-0 tabular-nums inline-flex items-center gap-1"><span>{{ $fb->rating }}</span><x-icon name="star-solid" class="w-3 h-3 shrink-0" /></span>
                        </div>
                    @empty
                        <div class="px-5 py-8 text-center text-sm text-gray-500">No player feedback submitted yet.</div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Right Sidebar: Vocabulary Chart & Maintenance Controls -->
        <div class="space-y-6">
            <div class="studio-card p-5">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-base font-bold text-ink">Word Distribution</h2>
                    <a href="{{ route('admin.words.index') }}" class="text-xs font-semibold text-gray-600 hover:text-ink underline">Edit Words</a>
                </div>
                <div class="max-w-[200px] mx-auto">
                    <canvas id="difficultyChart" height="190"></canvas>
                </div>
                <div class="mt-4 pt-4 border-t border-gray-200 grid grid-cols-3 gap-2 text-center">
                    <div class="p-2 rounded-lg bg-pop-green/35 border border-ink/20">
                        <div class="font-mono text-sm font-bold tabular-nums">{{ $easy_count }}</div>
                        <div class="text-[11px] font-semibold text-gray-600">Easy</div>
                    </div>
                    <div class="p-2 rounded-lg bg-pop-yellow/45 border border-ink/20">
                        <div class="font-mono text-sm font-bold tabular-nums">{{ $medium_count }}</div>
                        <div class="text-[11px] font-semibold text-gray-600">Medium</div>
                    </div>
                    <div class="p-2 rounded-lg bg-pop-red/40 border border-ink/20">
                        <div class="font-mono text-sm font-bold tabular-nums">{{ $hard_count }}</div>
                        <div class="text-[11px] font-semibold text-gray-600">Hard</div>
                    </div>
                </div>
            </div>

            <!-- System & Maintenance Controls -->
            <div class="studio-card p-5 space-y-4">
                <div>
                    <h2 class="text-base font-bold text-ink">System Controls</h2>
                    <p class="text-xs text-gray-500">Database cleanup, caches, and runtime status</p>
                </div>

                <div class="p-3.5 rounded-xl bg-paper border-2 border-ink/15 space-y-1.5 text-xs">
                    <div class="flex justify-between">
                        <span class="text-gray-600">Room creation</span>
                        <span class="font-bold {{ ($settings['allow_room_creation'] ?? '1') === '1' ? 'text-green-700' : 'text-red-700' }}">
                            {{ ($settings['allow_room_creation'] ?? '1') === '1' ? 'Open' : 'Paused' }}
                        </span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Public rooms &amp; Quick Play</span>
                        <span class="font-bold {{ ($settings['allow_public_rooms'] ?? '1') === '1' ? 'text-green-700' : 'text-amber-700' }}">
                            {{ ($settings['allow_public_rooms'] ?? '1') === '1' ? 'Enabled' : 'Private Only' }}
                        </span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Maintenance mode</span>
                        <span class="font-bold {{ ($settings['maintenance_mode'] ?? '0') === '1' ? 'text-red-700' : 'text-gray-800' }}">
                            {{ ($settings['maintenance_mode'] ?? '0') === '1' ? 'Enabled' : 'Off' }}
                        </span>
                    </div>
                    @php
                        $dashVoiceEnabled = ($settings['voice_chat_enabled'] ?? '1') === '1' && ($settings['voice_chat_scope'] ?? 'always') !== 'disabled';
                        $dashVoiceLabel = match ($dashVoiceEnabled ? ($settings['voice_chat_scope'] ?? 'always') : 'disabled') {
                            'lobby_only' => 'Lobby Only',
                            'game_only' => 'Game Only',
                            'disabled' => 'Disabled',
                            default => 'Enabled',
                        };
                    @endphp
                    <div class="flex justify-between">
                        <span class="text-gray-600">Voice / Audio chat</span>
                        <span class="font-bold {{ $dashVoiceEnabled ? 'text-green-700' : 'text-red-700' }}">
                            {{ $dashVoiceLabel }}
                        </span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Speak-to-guess</span>
                        <span class="font-bold {{ ($settings['voice_guess_enabled'] ?? '1') === '1' ? 'text-green-700' : 'text-red-700' }}">
                            {{ ($settings['voice_guess_enabled'] ?? '1') === '1' ? (($settings['voice_guess_auto_submit'] ?? '1') === '1' ? 'Auto-Send' : 'Review First') : 'Disabled' }}
                        </span>
                    </div>
                    @php
                        $dashMidgameEnabled = ($settings['allow_midgame_join'] ?? '1') === '1';
                        $dashMidgameVis = $settings['midgame_join_visibility'] ?? 'all';
                        $dashMidgameLabel = !$dashMidgameEnabled
                            ? 'Disabled'
                            : match ($dashMidgameVis) {
                                'public_only' => 'Public Only',
                                'private_only' => 'Private Only',
                                default => 'All Rooms',
                            };
                    @endphp
                    <div class="flex justify-between">
                        <span class="text-gray-600">Mid-game joining</span>
                        <span class="font-bold {{ $dashMidgameEnabled ? 'text-green-700' : 'text-red-700' }}">
                            {{ $dashMidgameLabel }}
                        </span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Active IP lockouts</span>
                        <span class="font-mono font-bold tabular-nums">{{ $lockout_count }}</span>
                    </div>
                </div>

                <form method="POST" action="{{ route('admin.settings.midgame-toggle') }}">
                    @csrf
                    <input type="hidden" name="enabled" value="{{ $dashMidgameEnabled ? '0' : '1' }}">
                    <button type="submit" class="w-full studio-btn {{ $dashMidgameEnabled ? 'bg-pop-yellow hover:bg-yellow-300' : 'bg-pop-green hover:bg-green-300' }} text-ink font-bold py-2.5 px-4 text-xs flex items-center justify-center gap-2">
                        <x-icon name="users" class="w-3.5 h-3.5 shrink-0" />
                        <span>{{ $dashMidgameEnabled ? 'Disable Mid-Game Join Globally' : 'Enable Mid-Game Join Globally' }}</span>
                    </button>
                </form>

                <form method="POST" action="{{ route('admin.settings.voice-toggle') }}">
                    @csrf
                    <input type="hidden" name="enabled" value="{{ $dashVoiceEnabled ? '0' : '1' }}">
                    <button type="submit" class="w-full studio-btn {{ $dashVoiceEnabled ? 'bg-pop-orange hover:bg-orange-300' : 'bg-pop-green hover:bg-green-300' }} text-ink font-bold py-2.5 px-4 text-xs flex items-center justify-center gap-2">
                        <x-icon name="mic" class="w-3.5 h-3.5 shrink-0" />
                        <span>{{ $dashVoiceEnabled ? 'Disable Voice Chat Globally' : 'Enable Voice Chat Globally' }}</span>
                    </button>
                </form>

                <form method="POST" action="{{ route('admin.cleanup') }}">
                    @csrf
                    <input type="hidden" name="scope" value="old_rooms">
                    <button type="submit" name="cleanup" class="w-full studio-btn bg-pop-red hover:bg-red-300 text-ink font-bold py-2.5 px-4 text-xs">
                        Cleanup Rooms Older Than {{ $settings['cleanup_old_room_hours'] ?? 24 }}h
                    </button>
                </form>

                <div class="grid grid-cols-2 gap-2.5">
                    <form method="POST" action="{{ route('admin.cleanup') }}">
                        @csrf
                        <input type="hidden" name="scope" value="full">
                        <button type="submit" class="w-full studio-btn bg-white hover:bg-pop-yellow text-ink font-bold py-2 px-3 text-xs">
                            Full Sweep
                        </button>
                    </form>
                    <form method="POST" action="{{ route('admin.cache-clear') }}">
                        @csrf
                        <button type="submit" class="w-full studio-btn bg-white hover:bg-pop-blue text-ink font-bold py-2 px-3 text-xs">
                            Flush Cache
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        const chartCanvas = document.getElementById('difficultyChart');
        if (chartCanvas) {
            new Chart(chartCanvas.getContext('2d'), {
                type: 'doughnut',
                data: {
                    labels: ['Easy', 'Medium', 'Hard'],
                    datasets: [{
                        data: [{{ $easy_count }}, {{ $medium_count }}, {{ $hard_count }}],
                        backgroundColor: ['#b9f6ca', '#ffeb3b', '#ff8a80'],
                        borderColor: '#1e1e1e',
                        borderWidth: 2
                    }]
                },
                options: {
                    cutout: '68%',
                    plugins: { legend: { display: false } }
                }
            });
        }

        setInterval(async () => {
            try {
                const res = await fetch(@json(route('admin.stats')), {
                    headers: { 'Accept': 'application/json' }
                });
                if (res.redirected || res.status === 401) {
                    window.location.reload();
                    return;
                }
                if (!res.ok) return;
                const data = await res.json();
                document.querySelectorAll('.stat-val').forEach(el => {
                    const key = el.dataset.stat;
                    if (key && Object.prototype.hasOwnProperty.call(data, key)) {
                        el.textContent = String(data[key]);
                    }
                });
            } catch (e) {}
        }, 15000);
    </script>
@endpush
