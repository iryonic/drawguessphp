@extends('admin.layouts.app')

@section('title', 'Feedback Inbox')
@section('page_title', 'Feedback Inbox')
@section('page_subtitle', 'Review player ratings, inspect messages, and clear resolved entries')

@section('header_actions')
    <div class="flex items-center gap-2">
        <span class="font-mono text-xs font-bold bg-pop-blue/40 border-2 border-ink px-3 py-1 rounded-lg tabular-nums">Total: {{ $total }}</span>
        <span class="font-mono text-xs font-bold bg-pop-yellow border-2 border-ink px-3 py-1 rounded-lg tabular-nums inline-flex items-center gap-1">
            <span>{{ number_format($avg_rating, 1) }}</span>
            <x-icon name="star-solid" class="w-3.5 h-3.5 shrink-0" />
            <span>avg</span>
        </span>
    </div>
@endsection

@section('content')
    <!-- Filters -->
    <div class="studio-card p-4 mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex flex-wrap gap-2">
            @foreach(['' => 'All Ratings', '5' => '5 Stars', '4' => '4 Stars', '3' => '3 Stars', 'low' => '1–2 Stars'] as $key => $label)
                <a href="{{ route('admin.feedbacks.index', array_filter(['rating' => $key, 'search' => $search])) }}"
                   class="px-3 py-1.5 rounded-xl border-2 text-xs font-bold transition-colors {{ $rating_filter === $key ? 'bg-pop-yellow border-ink shadow-[2px_2px_0px_#1e1e1e]' : 'bg-white border-gray-200 text-gray-600 hover:border-ink hover:text-ink' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('admin.feedbacks.index') }}" class="flex gap-2 w-full sm:w-auto">
            @if($rating_filter !== '')
                <input type="hidden" name="rating" value="{{ $rating_filter }}">
            @endif
            <input type="text" name="search" value="{{ $search }}" placeholder="Search player or feedback..." class="studio-input px-3.5 py-2 text-sm font-medium w-full sm:w-60">
            <button type="submit" class="studio-btn bg-ink text-white px-4 py-2 text-xs font-bold shrink-0">Filter</button>
            @if($search !== '' || $rating_filter !== '')
                <a href="{{ route('admin.feedbacks.index') }}" class="studio-btn bg-white hover:bg-pop-red/40 px-3 py-2 text-xs font-bold shrink-0">Clear</a>
            @endif
        </form>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        @forelse($feedbacks as $f)
            @php
                $ratingColor = $f->rating >= 4 ? 'bg-pop-green' : ($f->rating >= 3 ? 'bg-pop-yellow' : 'bg-pop-red');
            @endphp
            <div class="studio-card p-5 flex flex-col justify-between gap-4">
                <div>
                    <div class="flex justify-between items-start gap-2 mb-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-10 h-10 rounded-full bg-paper flex items-center justify-center text-base font-bold border-2 border-ink shrink-0">
                                {{ strtoupper(substr($f->username ?: 'A', 0, 1)) }}
                            </div>
                            <div class="min-w-0">
                                <p class="font-bold text-sm text-ink truncate">{{ $f->username ?: 'Anonymous' }}</p>
                                <p class="font-mono text-[11px] text-gray-500">{{ $f->created_at?->format('M j, Y H:i') ?? '—' }}</p>
                            </div>
                        </div>
                        <span class="{{ $ratingColor }} border-2 border-ink px-2 py-0.5 rounded font-mono text-xs font-bold shrink-0 tabular-nums inline-flex items-center gap-1">
                            <span>{{ $f->rating }}</span>
                            <x-icon name="star-solid" class="w-3 h-3 shrink-0" />
                        </span>
                    </div>

                    <div class="bg-paper rounded-xl p-3.5 border border-ink/20 text-sm text-gray-700 leading-relaxed max-h-36 overflow-y-auto">
                        {{ $f->message }}
                    </div>
                </div>

                <div class="flex items-center justify-between pt-2 border-t border-gray-100 text-xs">
                    @if($f->player && $f->player->room)
                        <a href="{{ route('admin.rooms.show', $f->player->room) }}" class="font-mono font-bold text-gray-600 hover:text-ink underline">
                            Room {{ $f->player->room->room_code }}
                        </a>
                    @else
                        <span class="text-gray-400">Guest / archived session</span>
                    @endif

                    <form method="POST" action="{{ route('admin.feedbacks.destroy', $f) }}" data-confirm="Delete this feedback entry permanently?" data-confirm-title="Delete Feedback" data-confirm-label="Delete">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="px-2.5 py-1 rounded-lg border border-ink bg-white hover:bg-pop-red font-bold text-xs">Delete</button>
                    </form>
                </div>
            </div>
        @empty
            <div class="col-span-full studio-card p-12 text-center">
                <p class="font-bold text-lg text-gray-500">No feedback entries match this view.</p>
            </div>
        @endforelse
    </div>

    @if($feedbacks->hasPages())
        <div class="mt-6">
            {{ $feedbacks->links('admin.partials.pagination') }}
        </div>
    @endif
@endsection
