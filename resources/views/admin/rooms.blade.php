@extends('admin.layouts.app')

@section('title', 'Rooms & Matches')
@section('page_title', 'Rooms & Live Matches')
@section('page_subtitle', 'Monitor active rooms, inspect live state, adjust rules, or terminate sessions')

@section('header_actions')
    <div class="font-mono text-xs font-bold bg-paper border-2 border-ink px-3 py-1.5 rounded-lg tabular-nums">
        {{ $counts['all'] }} total rooms
    </div>
@endsection

@section('content')
    <!-- Filter & Search Bar -->
    <div class="studio-card p-4 mb-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="flex flex-wrap items-center gap-2">
            @php
                $tabs = [
                    '' => ['label' => 'All', 'count' => $counts['all']],
                    'playing' => ['label' => 'Playing', 'count' => $counts['playing']],
                    'lobby' => ['label' => 'Lobby', 'count' => $counts['lobby']],
                    'finished' => ['label' => 'Finished', 'count' => $counts['finished']],
                ];
            @endphp
            @foreach($tabs as $key => $tab)
                @php $isCurrent = $status_filter === $key; @endphp
                <a href="{{ route('admin.rooms.index', array_filter(['status' => $key, 'search' => $search])) }}"
                   class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl border-2 text-xs font-bold transition-colors {{ $isCurrent ? 'bg-pop-yellow border-ink shadow-[2px_2px_0px_#1e1e1e]' : 'bg-white border-gray-200 text-gray-600 hover:border-ink hover:text-ink' }}">
                    <span>{{ $tab['label'] }}</span>
                    <span class="font-mono text-[11px] bg-white px-1.5 py-0.5 rounded border border-ink/20 tabular-nums">{{ $tab['count'] }}</span>
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('admin.rooms.index') }}" class="flex gap-2 w-full md:w-auto">
            @if($status_filter !== '')
                <input type="hidden" name="status" value="{{ $status_filter }}">
            @endif
            <input type="text" name="search" value="{{ $search }}" placeholder="Room code or host..." class="studio-input px-3.5 py-2 text-sm font-medium w-full md:w-64">
            <button type="submit" class="studio-btn bg-ink text-white px-4 py-2 text-xs font-bold shrink-0">Search</button>
            @if($search !== '' || $status_filter !== '')
                <a href="{{ route('admin.rooms.index') }}" class="studio-btn bg-white hover:bg-pop-red/40 px-3 py-2 text-xs font-bold shrink-0">Clear</a>
            @endif
        </form>
    </div>

    <!-- Rooms Table -->
    <form method="POST" action="{{ route('admin.rooms.bulk-terminate') }}" id="bulk-form">
        @csrf
        <div class="studio-card overflow-hidden">
            <div class="px-5 py-3.5 border-b-2 border-ink bg-paper flex flex-wrap justify-between items-center gap-3">
                <label class="inline-flex items-center gap-2.5 cursor-pointer select-none">
                    <input type="checkbox" id="select-all" class="w-4 h-4 rounded border-2 border-ink accent-ink">
                    <span class="text-xs font-bold text-gray-700">Select all visible</span>
                </label>

                <button type="submit" name="bulk_terminate"
                    data-confirm="Terminate all selected sessions? All players in those rooms will be disconnected."
                    data-confirm-title="Terminate Sessions"
                    data-confirm-label="Terminate"
                    class="studio-btn bg-pop-red hover:bg-red-300 text-ink px-4 py-2 text-xs font-bold">
                    Delete Selected
                </button>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-gray-50 text-xs font-semibold text-gray-500 border-b-2 border-gray-200">
                        <tr>
                            <th class="px-5 py-3.5 w-10"></th>
                            <th class="px-5 py-3.5">Room Code</th>
                            <th class="px-5 py-3.5">Host</th>
                            <th class="px-5 py-3.5">Players</th>
                            <th class="px-5 py-3.5">Status</th>
                            <th class="px-5 py-3.5">Progress & Config</th>
                            <th class="px-5 py-3.5 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-sm">
                        @forelse($rooms as $room)
                            @php
                                $statusValue = $room->status->value;
                                $cap = $room->max_players > 0 ? $room->max_players : 8;
                                $badgeClass = match ($statusValue) {
                                    'playing' => 'bg-pop-green border-ink text-ink',
                                    'lobby' => 'bg-pop-blue/45 border-ink text-ink',
                                    default => 'bg-gray-100 border-gray-300 text-gray-600',
                                };
                            @endphp
                            <tr class="hover:bg-pop-yellow/10 transition-colors">
                                <td class="px-5 py-4">
                                    <input type="checkbox" name="selected_rooms[]" value="{{ $room->id }}" class="room-checkbox w-4 h-4 rounded border-2 border-ink accent-ink">
                                </td>
                                <td class="px-5 py-4">
                                    <a href="{{ route('admin.rooms.show', $room) }}" class="font-mono font-bold text-sm bg-paper hover:bg-pop-yellow px-3 py-1 rounded-lg border-2 border-ink inline-block transition-colors">
                                        {{ $room->room_code }}
                                    </a>
                                    <div class="font-mono text-[11px] text-gray-400 mt-1">
                                        {{ $room->created_at?->diffForHumans() }}
                                    </div>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="font-bold text-ink">{{ $room->host?->username ?? 'Disconnected' }}</div>
                                    <div class="font-mono text-[11px] text-gray-500">Host #{{ $room->host_id ?? '—' }}</div>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-2">
                                        <span class="font-mono font-bold text-xs tabular-nums">{{ $room->players_count }} / {{ $cap }}</span>
                                        <div class="flex -space-x-1">
                                            @foreach($room->players->take(4) as $av)
                                                <span class="text-sm">{{ $av->avatar }}</span>
                                            @endforeach
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-4">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold border {{ $badgeClass }} capitalize">
                                        @if($statusValue === 'playing')
                                            <span class="w-1.5 h-1.5 rounded-full bg-green-700"></span>
                                        @endif
                                        {{ $statusValue }}
                                    </span>
                                    @if($room->latestRound && $statusValue === 'playing')
                                        <div class="font-mono text-[11px] text-gray-500 mt-1">
                                            {{ $room->latestRound->status->value }}
                                            @if($room->latestRound->word)
                                                &middot; {{ $room->latestRound->word->word }}
                                            @endif
                                        </div>
                                    @endif
                                </td>
                                <td class="px-5 py-4">
                                    <div class="font-mono text-xs font-bold text-ink tabular-nums">
                                        Round {{ $room->current_round }}/{{ $room->max_rounds }} &middot; {{ $room->round_duration }}s
                                    </div>
                                    <div class="flex items-center gap-2 mt-1">
                                        <div class="w-24 h-1.5 bg-gray-100 rounded-full overflow-hidden border border-ink/20">
                                            <div class="h-full bg-pop-pink" style="width: {{ min(100, ($room->current_round / max(1, $room->max_rounds)) * 100) }}%"></div>
                                        </div>
                                        <span class="font-mono text-[10px] font-bold px-1.5 py-0.5 rounded border {{ $room->allow_midgame_join === false ? 'bg-gray-100 border-gray-300 text-gray-500' : 'bg-pop-blue/30 border-ink/30 text-ink' }}">
                                            {{ $room->allow_midgame_join === false ? 'Late Join Off' : 'Late Join On' }}
                                        </span>
                                    </div>
                                </td>
                                <td class="px-5 py-4 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-2">
                                        <a href="{{ route('admin.rooms.show', $room) }}"
                                            class="studio-btn bg-white hover:bg-pop-blue px-3 py-1.5 text-xs font-bold">
                                            Inspect
                                        </a>
                                        <button type="submit" form="delete-room-{{ $room->id }}"
                                            data-confirm="Immediately terminate room {{ $room->room_code }}? Players will be disconnected."
                                            data-confirm-title="Terminate Room"
                                            data-confirm-label="Terminate"
                                            class="studio-btn bg-pop-red hover:bg-red-300 text-ink px-3 py-1.5 text-xs font-bold">
                                            Terminate
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-16 text-center text-sm text-gray-500 font-medium">
                                    No game sessions match this filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </form>

    @foreach($rooms as $room)
        <form id="delete-room-{{ $room->id }}" method="POST" action="{{ route('admin.rooms.destroy', $room) }}" class="hidden">
            @csrf
            @method('DELETE')
        </form>
    @endforeach
@endsection

@push('scripts')
    <script>
        const selectAll = document.getElementById('select-all');
        const checkboxes = document.querySelectorAll('.room-checkbox');
        if (selectAll) {
            selectAll.addEventListener('change', function () {
                checkboxes.forEach(cb => cb.checked = this.checked);
            });
        }
    </script>
@endpush
