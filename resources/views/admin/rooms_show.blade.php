@extends('admin.layouts.app')

@section('title', 'Inspect Room '.$room->room_code)
@section('page_title', 'Room '.$room->room_code.' Inspector')
@section('page_subtitle', 'Live match controls, player moderation, score adjustments, and chat feed')

@section('header_actions')
    <div class="flex items-center gap-2">
        <a href="{{ route('room.show', $room->room_code) }}" target="_blank" rel="noopener" class="studio-btn bg-white hover:bg-pop-blue px-3 py-1.5 text-xs font-bold inline-flex items-center gap-1.5">
            <span>Open Room View</span>
            <x-icon name="external-link" class="w-3.5 h-3.5 shrink-0" />
        </a>
        <a href="{{ route('admin.rooms.index') }}" class="studio-btn bg-paper hover:bg-gray-100 px-3 py-1.5 text-xs font-bold">
            &larr; All Rooms
        </a>
    </div>
@endsection

@section('content')
    @php
        $round = $room->latestRound;
        $statusVal = $room->status->value;
        $timeRemaining = ($round && $round->end_time && $round->status !== \App\Enums\RoundStatus::GameOver)
            ? max(0, $round->end_time->getTimestamp() - time())
            : null;
        $minDurCap = max(10, min(120, \App\Models\Setting::getInt('min_round_duration', 15)));
        $maxDurCap = max($minDurCap + 15, min(600, \App\Models\Setting::getInt('max_round_duration', 300)));
    @endphp

    <!-- Live Summary Strip -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="studio-card p-4">
            <div class="text-xs font-semibold text-gray-500">Room Status</div>
            <div class="text-xl font-bold mt-1 capitalize">{{ $statusVal }}</div>
            <div class="font-mono text-xs text-gray-500 mt-1">Created {{ $room->created_at?->diffForHumans() }}</div>
        </div>
        <div class="studio-card p-4 bg-pop-yellow/25">
            <div class="text-xs font-semibold text-gray-700">Current Round &amp; Timer</div>
            <div class="font-mono text-xl font-bold mt-1 tabular-nums">{{ $room->current_round }} / {{ $room->max_rounds }}</div>
            <div class="font-mono text-xs text-gray-700 mt-1">
                {{ $round ? $round->status->value : 'no round yet' }}
                @if($timeRemaining !== null)
                    &middot; <span class="font-bold">{{ $timeRemaining }}s left</span>
                @endif
            </div>
        </div>
        <div class="studio-card p-4 bg-pop-blue/20">
            <div class="text-xs font-semibold text-gray-700">Current Word & Drawer</div>
            <div class="text-lg font-bold mt-1 truncate">
                {{ $round?->word?->word ?? ($round ? 'Choosing / None' : 'Waiting to start') }}
            </div>
            <div class="text-xs text-gray-600 mt-1 truncate">
                Drawer: {{ $round?->drawer?->username ?? '—' }} &middot; {{ $strokes_count }} stroke(s)
            </div>
        </div>
        <div class="studio-card p-4 bg-pop-green/25">
            <div class="text-xs font-semibold text-gray-700">Capacity</div>
            <div class="font-mono text-xl font-bold mt-1 tabular-nums">{{ $room->players->count() }} / {{ $room->max_players ?: 8 }}</div>
            <div class="text-xs text-gray-600 mt-1">Host: {{ $room->host?->username ?? 'None' }}</div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Left 2 Cols: Players & Chat Moderation -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Player Roster & Score Control -->
            <div class="studio-card overflow-hidden">
                <div class="px-5 py-4 border-b-2 border-ink bg-paper flex items-center justify-between">
                    <div>
                        <h2 class="text-base font-bold">Players Roster ({{ $room->players->count() }})</h2>
                        <p class="text-xs text-gray-500">Transfer host, set exact scores, or kick players cleanly</p>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead class="bg-gray-50 text-xs font-semibold text-gray-500 border-b-2 border-gray-200">
                            <tr>
                                <th class="px-5 py-3">Player</th>
                                <th class="px-5 py-3">Role / Activity</th>
                                <th class="px-5 py-3">Score Control</th>
                                <th class="px-5 py-3 text-right">Moderation</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 text-sm">
                            @forelse($room->players as $p)
                                @php $isOnline = $p->last_active && $p->last_active->greaterThanOrEqualTo(now()->subSeconds($timeout_seconds)); @endphp
                                <tr class="hover:bg-pop-yellow/10">
                                    <td class="px-5 py-3.5">
                                        <div class="flex items-center gap-2.5">
                                            <span class="text-2xl leading-none">{{ $p->avatar }}</span>
                                            <div>
                                                <div class="font-bold text-ink">{{ $p->username }}</div>
                                                <div class="font-mono text-[11px] text-gray-500">ID #{{ $p->id }} &middot; Turn {{ $p->turn_order }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-5 py-3.5">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            @if($p->is_host)
                                                <span class="px-2 py-0.5 rounded bg-pop-yellow border border-ink text-[11px] font-bold">Host</span>
                                            @endif
                                            @if($round && $round->drawer_id === $p->id)
                                                <span class="px-2 py-0.5 rounded bg-pop-purple/60 border border-ink text-[11px] font-bold">Drawer</span>
                                            @endif
                                            @if($p->can_draw === false)
                                                <span class="px-2 py-0.5 rounded bg-pop-blue/40 border border-ink text-[11px] font-bold">Guess-Only</span>
                                            @endif
                                            <span class="px-2 py-0.5 rounded border text-[11px] font-mono {{ $isOnline ? 'bg-pop-green/50 border-ink text-ink' : 'bg-gray-100 border-gray-300 text-gray-500' }}">
                                                {{ $isOnline ? 'Online' : 'Idle' }}
                                            </span>
                                        </div>
                                        <div class="font-mono text-[11px] text-gray-400 mt-1">{{ $p->last_active?->diffForHumans() ?? 'Never' }}</div>
                                    </td>
                                    <td class="px-5 py-3.5">
                                        <form method="POST" action="{{ route('admin.rooms.player-action', [$room, $p]) }}" class="flex items-center gap-1.5">
                                            @csrf
                                            <input type="hidden" name="action" value="set_score">
                                            <input type="number" name="score" value="{{ $p->score }}" min="0" max="999999" class="studio-input w-20 px-2 py-1 font-mono text-xs font-bold tabular-nums">
                                            <button type="submit" class="px-2.5 py-1 rounded-lg border-2 border-ink bg-white hover:bg-pop-green text-xs font-bold">Set</button>
                                        </form>
                                    </td>
                                    <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            @if(! $p->is_host)
                                                <form method="POST" action="{{ route('admin.rooms.player-action', [$room, $p]) }}">
                                                    @csrf
                                                    <input type="hidden" name="action" value="make_host">
                                                    <button type="submit" class="px-2.5 py-1 rounded-lg border-2 border-ink bg-white hover:bg-pop-yellow text-xs font-bold">Make Host</button>
                                                </form>
                                            @endif
                                            <form method="POST" action="{{ route('admin.rooms.player-action', [$room, $p]) }}" data-confirm="Kick {{ $p->username }} from this room?" data-confirm-title="Kick Player" data-confirm-label="Kick">
                                                @csrf
                                                <input type="hidden" name="action" value="kick">
                                                <button type="submit" class="px-2.5 py-1 rounded-lg border-2 border-ink bg-pop-red hover:bg-red-300 text-xs font-bold">Kick</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-5 py-8 text-center text-gray-500">No players currently in this room.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Room Chat Feed & Announcement -->
            <div class="studio-card overflow-hidden">
                <div class="px-5 py-4 border-b-2 border-ink bg-paper flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-bold">Live Chat & Moderation Log</h2>
                        <p class="text-xs text-gray-500">Latest 60 messages in room {{ $room->room_code }}</p>
                    </div>
                    <form method="POST" action="{{ route('admin.rooms.action', $room) }}" data-confirm="Clear all chat history in this room?" data-confirm-title="Clear Chat" data-confirm-label="Clear">
                        @csrf
                        <input type="hidden" name="action" value="clear_chat">
                        <button type="submit" class="studio-btn bg-white hover:bg-pop-red px-3 py-1.5 text-xs font-bold">Clear Chat</button>
                    </form>
                </div>

                <!-- Send Admin System Message -->
                <form method="POST" action="{{ route('admin.rooms.action', $room) }}" class="p-4 border-b-2 border-gray-100 bg-gray-50 flex gap-2">
                    @csrf
                    <input type="hidden" name="action" value="announce">
                    <input type="text" name="announcement" required maxlength="220" placeholder="Broadcast a system message to all players in this room..."
                        class="studio-input flex-1 px-3.5 py-2 text-sm font-medium">
                    <button type="submit" class="studio-btn bg-pop-yellow hover:bg-yellow-300 px-4 py-2 text-xs font-bold shrink-0">
                        Send Notice
                    </button>
                </form>

                <div class="divide-y divide-gray-100 max-h-[380px] overflow-y-auto">
                    @forelse($messages as $m)
                        <div class="px-5 py-2.5 flex items-center justify-between gap-3 text-sm hover:bg-gray-50">
                            <div class="min-w-0 flex items-baseline gap-2 flex-wrap">
                                <span class="font-mono text-[11px] px-1.5 py-0.5 rounded border border-gray-300 bg-gray-100">{{ $m->type->value }}</span>
                                <span class="font-bold text-ink">{{ $m->player?->username ?? 'System' }}:</span>
                                <span class="text-gray-700 break-words">{{ $m->message }}</span>
                                <span class="font-mono text-[11px] text-gray-400">{{ $m->created_at?->format('H:i:s') }}</span>
                            </div>
                            <form method="POST" action="{{ route('admin.rooms.messages.destroy', [$room, $m]) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-xs font-bold text-red-600 hover:underline px-2 py-1 shrink-0">Delete</button>
                            </form>
                        </div>
                    @empty
                        <div class="px-5 py-8 text-center text-gray-500 text-sm">No chat messages in this room yet.</div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Right Sidebar: Match Controls & Room Config -->
        <div class="space-y-6">
            <div class="studio-card p-5 space-y-3">
                <h2 class="text-base font-bold">Match Flow Controls</h2>
                <p class="text-xs text-gray-500 mb-2">Override round state immediately</p>

                @if(in_array($statusVal, ['lobby', 'finished'], true))
                    <form method="POST" action="{{ route('admin.rooms.action', $room) }}">
                        @csrf
                        <input type="hidden" name="action" value="start_game">
                        <button type="submit" class="w-full studio-btn bg-pop-green hover:bg-green-300 py-2.5 px-4 text-xs font-bold">
                            Force Start Match
                        </button>
                    </form>
                @endif

                @if($statusVal === 'playing')
                    <form method="POST" action="{{ route('admin.rooms.action', $room) }}">
                        @csrf
                        <input type="hidden" name="action" value="next_turn">
                        <button type="submit" class="w-full studio-btn bg-pop-blue hover:bg-blue-300 py-2.5 px-4 text-xs font-bold">
                            Skip to Next Turn
                        </button>
                    </form>

                    <form method="POST" action="{{ route('admin.rooms.action', $room) }}">
                        @csrf
                        <input type="hidden" name="action" value="clear_canvas">
                        <button type="submit" class="w-full studio-btn bg-white hover:bg-pop-yellow py-2.5 px-4 text-xs font-bold">
                            Clear Active Canvas
                        </button>
                    </form>

                    <form method="POST" action="{{ route('admin.rooms.action', $room) }}" data-confirm="Force end match and show final podium?" data-confirm-title="Force End Match" data-confirm-label="End Match" data-confirm-tone="default">
                        @csrf
                        <input type="hidden" name="action" value="end_game">
                        <button type="submit" class="w-full studio-btn bg-pop-orange hover:bg-orange-300 py-2.5 px-4 text-xs font-bold">
                            Force End Match
                        </button>
                    </form>

                    @if($round && $round->end_time)
                        <div class="pt-3 border-t-2 border-gray-100 space-y-2">
                            <div class="flex items-center justify-between text-xs font-bold">
                                <span>Live Timer Control</span>
                                <span class="font-mono text-[11px] bg-pop-yellow/60 border border-ink px-1.5 py-0.5 rounded tabular-nums">{{ $timeRemaining ?? 0 }}s left</span>
                            </div>
                            <div class="grid grid-cols-3 gap-1.5">
                                <form method="POST" action="{{ route('admin.rooms.action', $room) }}">
                                    @csrf
                                    <input type="hidden" name="action" value="sub_time_15">
                                    <button type="submit" class="w-full studio-btn bg-white hover:bg-pop-red/40 py-1.5 text-xs font-mono font-bold">-15s</button>
                                </form>
                                <form method="POST" action="{{ route('admin.rooms.action', $room) }}">
                                    @csrf
                                    <input type="hidden" name="action" value="add_time_15">
                                    <button type="submit" class="w-full studio-btn bg-white hover:bg-pop-green py-1.5 text-xs font-mono font-bold">+15s</button>
                                </form>
                                <form method="POST" action="{{ route('admin.rooms.action', $room) }}">
                                    @csrf
                                    <input type="hidden" name="action" value="add_time_30">
                                    <button type="submit" class="w-full studio-btn bg-white hover:bg-pop-green py-1.5 text-xs font-mono font-bold">+30s</button>
                                </form>
                            </div>
                            <form method="POST" action="{{ route('admin.rooms.action', $room) }}" class="flex gap-1.5">
                                @csrf
                                <input type="hidden" name="action" value="set_time">
                                <input type="number" name="seconds" min="1" max="600" value="{{ max(1, $timeRemaining ?? 30) }}" class="studio-input flex-1 px-2.5 py-1.5 font-mono text-xs font-bold tabular-nums">
                                <button type="submit" class="studio-btn bg-ink text-white px-3 py-1.5 text-xs font-bold shrink-0">Set (s)</button>
                            </form>
                            <form method="POST" action="{{ route('admin.rooms.action', $room) }}">
                                @csrf
                                <input type="hidden" name="action" value="expire_phase">
                                <button type="submit" class="w-full studio-btn bg-pop-purple/50 hover:bg-pop-purple py-2 text-xs font-bold">
                                    Finish Phase Now
                                </button>
                            </form>
                        </div>
                    @endif
                @endif

                <form method="POST" action="{{ route('admin.rooms.action', $room) }}">
                    @csrf
                    <input type="hidden" name="action" value="toggle_midgame_join">
                    <button type="submit" class="w-full studio-btn {{ $room->allow_midgame_join === false ? 'bg-pop-green hover:bg-green-300' : 'bg-pop-blue/60 hover:bg-pop-blue' }} py-2.5 px-4 text-xs font-bold flex items-center justify-center gap-1.5">
                        <x-icon name="{{ $room->allow_midgame_join === false ? 'users' : 'lock' }}" class="w-3.5 h-3.5 shrink-0" />
                        <span>{{ $room->allow_midgame_join === false ? 'Allow Mid-Game Join in Room' : 'Lock Room Against Late Joins' }}</span>
                    </button>
                </form>

                <form method="POST" action="{{ route('admin.rooms.action', $room) }}">
                    @csrf
                    <input type="hidden" name="action" value="toggle_voice">
                    <button type="submit" class="w-full studio-btn {{ $room->voice_enabled === false ? 'bg-pop-green hover:bg-green-300' : 'bg-pop-orange/60 hover:bg-pop-orange' }} py-2.5 px-4 text-xs font-bold flex items-center justify-center gap-1.5">
                        <x-icon name="mic" class="w-3.5 h-3.5 shrink-0" />
                        <span>{{ $room->voice_enabled === false ? 'Enable Voice in This Room' : 'Disable Voice in This Room' }}</span>
                    </button>
                </form>

                <form method="POST" action="{{ route('admin.rooms.action', $room) }}" data-confirm="Reset room to lobby and zero all player scores?" data-confirm-title="Reset Room" data-confirm-label="Reset">
                    @csrf
                    <input type="hidden" name="action" value="reset_lobby">
                    <button type="submit" class="w-full studio-btn bg-white hover:bg-pop-yellow py-2.5 px-4 text-xs font-bold">
                        Reset Room to Lobby
                    </button>
                </form>

                <div class="pt-3 border-t-2 border-gray-100">
                    <form method="POST" action="{{ route('admin.rooms.destroy', $room) }}" data-confirm="Permanently delete room {{ $room->room_code }}?" data-confirm-title="Delete Room" data-confirm-label="Delete Room">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="w-full studio-btn bg-pop-red hover:bg-red-300 py-2.5 px-4 text-xs font-bold">
                            Delete Room Permanently
                        </button>
                    </form>
                </div>
            </div>

            <!-- Edit Room Rules Live -->
            <div class="studio-card p-5">
                <h2 class="text-base font-bold mb-1">Room Configuration</h2>
                <p class="text-xs text-gray-500 mb-4">Modify live limits for this specific room</p>

                <form method="POST" action="{{ route('admin.rooms.update', $room) }}" class="space-y-4">
                    @csrf
                    @method('PATCH')
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Max Rounds (1–30)</label>
                        <input type="number" name="max_rounds" min="1" max="30" value="{{ $room->max_rounds }}" class="studio-input w-full px-3 py-2 font-mono text-sm font-bold tabular-nums">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Turn Duration Seconds ({{ $minDurCap }}–{{ $maxDurCap }})</label>
                        <input type="number" name="round_duration" min="{{ $minDurCap }}" max="{{ $maxDurCap }}" value="{{ $room->round_duration }}" class="studio-input w-full px-3 py-2 font-mono text-sm font-bold tabular-nums">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Max Players (2–40)</label>
                        <input type="number" name="max_players" min="2" max="40" value="{{ $room->max_players ?: 8 }}" class="studio-input w-full px-3 py-2 font-mono text-sm font-bold tabular-nums">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Word Difficulty Pool</label>
                        @php $curDiff = ($room->word_difficulty ?? \App\Enums\RoomDifficulty::Mixed)->value; @endphp
                        <select name="word_difficulty" class="studio-input w-full px-3 py-2 text-sm font-bold bg-white">
                            <option value="mixed" {{ $curDiff === 'mixed' ? 'selected' : '' }}>Mixed (All levels)</option>
                            <option value="easy" {{ $curDiff === 'easy' ? 'selected' : '' }}>Easy only</option>
                            <option value="medium" {{ $curDiff === 'medium' ? 'selected' : '' }}>Medium only</option>
                            <option value="hard" {{ $curDiff === 'hard' ? 'selected' : '' }}>Hard only</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Room Audio / Voice Chat</label>
                        <select name="voice_enabled" class="studio-input w-full px-3 py-2 text-sm font-bold bg-white">
                            <option value="1" {{ $room->voice_enabled !== false ? 'selected' : '' }}>Allowed (Follows global admin setting)</option>
                            <option value="0" {{ $room->voice_enabled === false ? 'selected' : '' }}>Disabled for this room</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Mid-Game Late Joining</label>
                        <select name="allow_midgame_join" class="studio-input w-full px-3 py-2 text-sm font-bold bg-white">
                            <option value="1" {{ $room->allow_midgame_join !== false ? 'selected' : '' }}>Open (Follows global admin rules)</option>
                            <option value="0" {{ $room->allow_midgame_join === false ? 'selected' : '' }}>Locked once game starts</option>
                        </select>
                    </div>
                    <button type="submit" class="w-full studio-btn bg-ink text-white hover:bg-gray-800 py-2.5 text-xs font-bold">
                        Save Room Settings
                    </button>
                </form>
            </div>
        </div>
    </div>
@endsection
