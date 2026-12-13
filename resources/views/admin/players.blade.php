@extends('admin.layouts.app')

@section('title', 'Players & Moderation')
@section('page_title', 'Players & Moderation')
@section('page_subtitle', 'Inspect connected players across all rooms, edit scores or nicknames, and kick idle users')

@section('header_actions')
    <form method="POST" action="{{ route('admin.players.purge') }}" data-confirm="Purge stale inactive players and old rooms according to configured timeouts?" data-confirm-title="Purge Inactive Players" data-confirm-label="Purge">
        @csrf
        <button type="submit" class="studio-btn bg-pop-red hover:bg-red-300 px-3.5 py-1.5 text-xs font-bold">
            Purge Stale Players
        </button>
    </form>
@endsection

@section('content')
    <!-- Filter & Stats -->
    <div class="studio-card p-4 mb-6 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="flex flex-wrap items-center gap-2">
            @php
                $filters = [
                    'all' => ['label' => 'All Players', 'count' => $total_players],
                    'active' => ['label' => 'Online Now', 'count' => $active_count],
                    'hosts' => ['label' => 'Room Hosts', 'count' => $hosts_count],
                    'stale' => ['label' => 'Idle > '.$timeout_seconds.'s', 'count' => max(0, $total_players - $active_count)],
                ];
            @endphp
            @foreach($filters as $key => $meta)
                <a href="{{ route('admin.players.index', array_filter(['filter' => $key, 'search' => $search])) }}"
                   class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl border-2 text-xs font-bold transition-colors {{ $filter === $key ? 'bg-pop-yellow border-ink shadow-[2px_2px_0px_#1e1e1e]' : 'bg-white border-gray-200 text-gray-600 hover:border-ink hover:text-ink' }}">
                    <span>{{ $meta['label'] }}</span>
                    <span class="font-mono text-[11px] bg-white px-1.5 py-0.5 rounded border border-ink/20 tabular-nums">{{ $meta['count'] }}</span>
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('admin.players.index') }}" class="flex gap-2 w-full lg:w-auto">
            @if($filter !== 'all')
                <input type="hidden" name="filter" value="{{ $filter }}">
            @endif
            <input type="text" name="search" value="{{ $search }}" placeholder="Player name or room code..." class="studio-input px-3.5 py-2 text-sm font-medium w-full lg:w-64">
            <button type="submit" class="studio-btn bg-ink text-white px-4 py-2 text-xs font-bold shrink-0">Search</button>
            @if($search !== '' || $filter !== 'all')
                <a href="{{ route('admin.players.index') }}" class="studio-btn bg-white hover:bg-pop-red/40 px-3 py-2 text-xs font-bold shrink-0">Clear</a>
            @endif
        </form>
    </div>

    <div class="studio-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead class="bg-gray-50 text-xs font-semibold text-gray-500 border-b-2 border-gray-200">
                    <tr>
                        <th class="px-5 py-3.5">Player</th>
                        <th class="px-5 py-3.5">Room</th>
                        <th class="px-5 py-3.5">Score</th>
                        <th class="px-5 py-3.5">Last Seen</th>
                        <th class="px-5 py-3.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-sm">
                    @forelse($players as $p)
                        @php $isActive = $p->last_active && $p->last_active->greaterThanOrEqualTo(now()->subSeconds($timeout_seconds)); @endphp
                        <tr class="hover:bg-pop-yellow/10">
                            <td class="px-5 py-4">
                                <form method="POST" action="{{ route('admin.players.update', $p) }}" class="flex flex-wrap items-center gap-2">
                                    @csrf
                                    @method('PATCH')
                                    <input type="text" name="avatar" value="{{ $p->avatar }}" maxlength="10" class="studio-input w-12 px-2 py-1 text-center text-lg" aria-label="Avatar">
                                    <input type="text" name="username" value="{{ $p->username }}" maxlength="50" class="studio-input w-36 px-2.5 py-1 text-sm font-bold" aria-label="Username">
                                    <input type="hidden" name="score" value="{{ $p->score }}" id="player-score-hidden-{{ $p->id }}">
                                    <button type="submit" class="px-2.5 py-1 rounded-lg border-2 border-ink bg-white hover:bg-pop-green text-xs font-bold">Save</button>
                                </form>
                                <div class="mt-1 flex items-center gap-2">
                                    <span class="font-mono text-[11px] text-gray-400">ID #{{ $p->id }}</span>
                                    @if($p->is_host)
                                        <span class="px-2 py-0.5 rounded bg-pop-yellow border border-ink text-[10px] font-bold">Host</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-5 py-4">
                                @if($p->room)
                                    <a href="{{ route('admin.rooms.show', $p->room) }}" class="font-mono font-bold text-xs bg-paper hover:bg-pop-blue px-2.5 py-1 rounded border-2 border-ink inline-block">
                                        {{ $p->room->room_code }}
                                    </a>
                                    <div class="font-mono text-[11px] text-gray-500 mt-1 capitalize">{{ $p->room->status->value }}</div>
                                @else
                                    <span class="text-xs text-gray-400">No room</span>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                <form method="POST" action="{{ route('admin.players.update', $p) }}" class="flex items-center gap-1.5">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="avatar" value="{{ $p->avatar }}">
                                    <input type="hidden" name="username" value="{{ $p->username }}">
                                    <input type="number" name="score" value="{{ $p->score }}" min="0" max="999999" class="studio-input w-20 px-2 py-1 font-mono text-xs font-bold tabular-nums">
                                    <button type="submit" class="px-2 py-1 rounded border border-ink bg-white hover:bg-pop-yellow text-xs font-bold">Set</button>
                                </form>
                            </td>
                            <td class="px-5 py-4">
                                <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded text-xs font-mono border {{ $isActive ? 'bg-pop-green/45 border-ink' : 'bg-gray-100 border-gray-300 text-gray-500' }}">
                                    {{ $isActive ? 'Online' : 'Idle' }}
                                </span>
                                <div class="font-mono text-[11px] text-gray-400 mt-1">{{ $p->last_active?->diffForHumans() ?? '—' }}</div>
                            </td>
                            <td class="px-5 py-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-2">
                                    @if(! $p->is_host && $p->room)
                                        <form method="POST" action="{{ route('admin.players.make-host', $p) }}">
                                            @csrf
                                            <button type="submit" class="studio-btn bg-white hover:bg-pop-yellow px-3 py-1.5 text-xs font-bold">Make Host</button>
                                        </form>
                                    @endif
                                    <form method="POST" action="{{ route('admin.players.destroy', $p) }}" data-confirm="Kick {{ $p->username }} from their room?" data-confirm-title="Kick Player" data-confirm-label="Kick">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="studio-btn bg-pop-red hover:bg-red-300 px-3 py-1.5 text-xs font-bold">Kick</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-16 text-center text-sm text-gray-500 font-medium">No players match your filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($players->hasPages())
            <div class="px-5 py-4 border-t-2 border-gray-100 bg-paper">
                {{ $players->links('admin.partials.pagination') }}
            </div>
        @endif
    </div>
@endsection
