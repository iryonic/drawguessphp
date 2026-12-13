@extends('admin.layouts.app')

@section('title', 'Vocabulary Library')
@section('page_title', 'Vocabulary Library')
@section('page_subtitle', 'Add, edit, categorize, filter, and export drawing prompts')

@section('header_actions')
    <a href="{{ route('admin.words.export', ['difficulty' => $filter_diff, 'category' => $filter_category]) }}" class="studio-btn bg-white hover:bg-pop-green px-3.5 py-1.5 text-xs font-bold inline-flex items-center gap-1.5">
        Export CSV
    </a>
@endsection

@section('content')
    <!-- Search, Filter & Sort Toolbar -->
    <div class="studio-card p-4 mb-6 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
        <div class="text-xs font-bold text-gray-600 tabular-nums">
            Showing {{ $words_list->count() }} of {{ $words_list->total() }} filtered ({{ $total_all }} total in library)
        </div>

        <form method="GET" action="{{ route('admin.words.index') }}" class="flex flex-wrap gap-2 w-full lg:w-auto">
            <input type="text" name="search" value="{{ $search }}" placeholder="Search words..." class="studio-input flex-1 sm:w-48 px-3.5 py-2 text-sm font-semibold">
            <select name="difficulty" onchange="this.form.submit()" class="studio-input px-3 py-2 text-xs font-bold bg-white">
                <option value="">All levels</option>
                <option value="easy" {{ $filter_diff === 'easy' ? 'selected' : '' }}>Easy ({{ $easy_count }})</option>
                <option value="medium" {{ $filter_diff === 'medium' ? 'selected' : '' }}>Medium ({{ $medium_count }})</option>
                <option value="hard" {{ $filter_diff === 'hard' ? 'selected' : '' }}>Hard ({{ $hard_count }})</option>
            </select>
            <select name="category" onchange="this.form.submit()" class="studio-input px-3 py-2 text-xs font-bold bg-white">
                <option value="">All categories</option>
                @foreach($categories as $catSlug => $catLabel)
                    <option value="{{ $catSlug }}" {{ $filter_category === $catSlug ? 'selected' : '' }}>{{ $catLabel }}</option>
                @endforeach
            </select>
            <select name="sort" onchange="this.form.submit()" class="studio-input px-3 py-2 text-xs font-bold bg-white">
                <option value="word_asc" {{ $sort === 'word_asc' ? 'selected' : '' }}>A &rarr; Z</option>
                <option value="word_desc" {{ $sort === 'word_desc' ? 'selected' : '' }}>Z &rarr; A</option>
                <option value="newest" {{ $sort === 'newest' ? 'selected' : '' }}>Newest first</option>
                <option value="difficulty" {{ $sort === 'difficulty' ? 'selected' : '' }}>By difficulty</option>
                <option value="category" {{ $sort === 'category' ? 'selected' : '' }}>By category</option>
            </select>
            <button type="submit" class="studio-btn bg-ink text-white px-4 py-2 text-xs font-bold">Go</button>
            @if($search !== '' || $filter_diff !== '' || $filter_category !== '' || $sort !== 'word_asc')
                <a href="{{ route('admin.words.index') }}" class="studio-btn bg-white hover:bg-pop-red/40 px-3 py-2 text-xs font-bold shrink-0">Clear</a>
            @endif
        </form>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
        <!-- Left Sidebar: Batch Add + Distribution -->
        <div class="lg:col-span-1 space-y-6">
            <div class="studio-card p-5">
                <h2 class="text-base font-bold mb-1">Batch Import Words</h2>
                <p class="text-xs text-gray-500 mb-4">Comma or newline separated (duplicates skipped)</p>

                <form method="POST" action="{{ route('admin.words.bulk-store') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label for="words_bulk" class="block text-xs font-semibold text-gray-600 mb-1.5">Word list</label>
                        <textarea id="words_bulk" name="words_bulk" rows="5" required
                            class="studio-input w-full p-3 text-sm font-semibold resize-y"
                            placeholder="Rocket, Volcano, Sunglasses..."></textarea>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1.5">Difficulty level</label>
                        <div class="grid grid-cols-3 gap-2">
                            @foreach(['easy' => 'bg-pop-green', 'medium' => 'bg-pop-yellow', 'hard' => 'bg-pop-red'] as $d => $bgClass)
                                <label class="cursor-pointer">
                                    <input type="radio" name="difficulty" value="{{ $d }}" class="peer hidden" {{ $d === 'easy' ? 'checked' : '' }}>
                                    <div class="text-center py-2 rounded-lg border-2 border-gray-200 font-bold text-xs capitalize peer-checked:border-ink peer-checked:{{ $bgClass }} peer-checked:shadow-[2px_2px_0px_#1e1e1e] transition-all">
                                        {{ $d }}
                                    </div>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <label for="bulk_category" class="block text-xs font-semibold text-gray-600 mb-1.5">Category</label>
                        <select id="bulk_category" name="category" class="studio-input w-full px-3 py-2 text-xs font-bold bg-white">
                            @foreach($categories as $catSlug => $catLabel)
                                <option value="{{ $catSlug }}">{{ $catLabel }}</option>
                            @endforeach
                        </select>
                    </div>

                    <button type="submit" name="add_bulk" class="w-full studio-btn bg-pop-yellow hover:bg-yellow-300 text-ink font-bold py-2.5 text-sm">
                        Import Words
                    </button>
                </form>
            </div>

            <div class="studio-card p-5 space-y-3">
                <h2 class="text-sm font-bold text-ink">Library Breakdown</h2>
                @foreach([['Easy', $easy_count, 'bg-pop-green'], ['Medium', $medium_count, 'bg-pop-yellow'], ['Hard', $hard_count, 'bg-pop-red']] as [$label, $count, $bar])
                    @php $pct = $total_all > 0 ? ($count / $total_all) * 100 : 0; @endphp
                    <div>
                        <div class="flex justify-between text-xs font-semibold mb-1 tabular-nums">
                            <span>{{ $label }}</span>
                            <span class="font-mono font-bold">{{ $count }}</span>
                        </div>
                        <div class="w-full h-2 bg-gray-100 rounded-full overflow-hidden border border-ink/20">
                            <div class="{{ $bar }} h-full" style="width: {{ $pct }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Main Word Table -->
        <div class="lg:col-span-3">
            <form method="POST" action="{{ route('admin.words.bulk-action') }}" id="bulk_form">
                @csrf
                <input type="hidden" name="ids_json" id="ids_json">

                <div class="studio-card overflow-hidden">
                    <div class="px-5 py-3.5 border-b-2 border-ink bg-paper flex flex-wrap justify-between items-center gap-3">
                        <label class="inline-flex items-center gap-2.5 cursor-pointer select-none">
                            <input type="checkbox" onclick="toggleAllWords(this)" class="w-4 h-4 rounded border-2 border-ink accent-ink">
                            <span class="text-xs font-bold text-gray-700">Select all visible</span>
                        </label>

                        <div class="flex items-center gap-2">
                            <select name="bulk_action" id="bulk_action_sel" class="studio-input px-3 py-1.5 text-xs font-bold bg-white">
                                <option value="">Bulk action...</option>
                                <optgroup label="Difficulty">
                                    <option value="set_easy">Move to Easy</option>
                                    <option value="set_medium">Move to Medium</option>
                                    <option value="set_hard">Move to Hard</option>
                                </optgroup>
                                <optgroup label="Category">
                                    @foreach($categories as $catSlug => $catLabel)
                                        <option value="cat_{{ $catSlug }}">Category: {{ $catLabel }}</option>
                                    @endforeach
                                </optgroup>
                                <option value="delete">Delete selected</option>
                            </select>
                            <button type="button" onclick="submitBulkWords()" class="studio-btn bg-ink text-white px-4 py-1.5 text-xs font-bold">
                                Apply
                            </button>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead class="bg-gray-50 text-xs font-semibold text-gray-500 border-b-2 border-gray-200">
                                <tr>
                                    <th class="px-5 py-3 w-10"></th>
                                    <th class="px-5 py-3">Word</th>
                                    <th class="px-5 py-3">Difficulty</th>
                                    <th class="px-5 py-3">Category</th>
                                    <th class="px-5 py-3 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 text-sm">
                                @forelse($words_list as $row)
                                    @php
                                        $diffVal = $row->difficulty->value;
                                        $catVal = $row->category ?: 'general';
                                        $cl = match ($diffVal) {
                                            'easy' => 'bg-pop-green border-ink text-ink',
                                            'medium' => 'bg-pop-yellow border-ink text-ink',
                                            default => 'bg-pop-red border-ink text-ink',
                                        };
                                    @endphp
                                    <tr class="hover:bg-pop-yellow/10">
                                        <td class="px-5 py-3">
                                            <input type="checkbox" name="selected_ids[]" value="{{ $row->id }}" class="w-4 h-4 rounded border-2 border-ink accent-ink">
                                        </td>
                                        <td class="px-5 py-3 font-bold text-ink">
                                            {{ $row->word }}
                                        </td>
                                        <td class="px-5 py-3">
                                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold border capitalize {{ $cl }}">
                                                {{ $diffVal }}
                                            </span>
                                        </td>
                                        <td class="px-5 py-3">
                                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold border border-gray-300 bg-paper text-gray-700">
                                                {{ $categories[$catVal] ?? ucfirst($catVal) }}
                                            </span>
                                        </td>
                                        <td class="px-5 py-3 text-right whitespace-nowrap">
                                            <div class="inline-flex items-center gap-2">
                                                <button type="button"
                                                    onclick="openEditWordModal({{ $row->id }}, @js($row->word), @js($diffVal), @js($catVal))"
                                                    class="px-2.5 py-1 rounded-lg border-2 border-ink bg-white hover:bg-pop-blue text-xs font-bold">
                                                    Edit
                                                </button>
                                                <button type="submit" form="delete-word-{{ $row->id }}"
                                                    data-confirm="Delete &quot;{{ $row->word }}&quot;?"
                                                    data-confirm-title="Delete Word"
                                                    data-confirm-label="Delete"
                                                    class="px-2.5 py-1 rounded-lg border-2 border-ink bg-pop-red hover:bg-red-300 text-xs font-bold">
                                                    Delete
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="py-16 text-center text-gray-500 font-medium">No words match your current filter.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if($words_list->hasPages())
                        <div class="px-5 py-4 border-t-2 border-gray-100 bg-paper">
                            {{ $words_list->links('admin.partials.pagination') }}
                        </div>
                    @endif
                </div>
            </form>

            @foreach($words_list as $row)
                <form id="delete-word-{{ $row->id }}" method="POST" action="{{ route('admin.words.destroy', $row) }}" class="hidden">
                    @csrf
                    @method('DELETE')
                </form>
            @endforeach
        </div>
    </div>

    <!-- Edit Word Modal -->
    <div id="edit-word-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/40 p-4">
        <div class="studio-card w-full max-w-md p-6 bg-white">
            <div class="flex items-center justify-between mb-4 pb-3 border-b-2 border-ink">
                <h3 class="text-lg font-bold">Edit Word</h3>
                <button type="button" onclick="closeEditWordModal()" class="text-xl font-bold px-2 hover:bg-gray-100 rounded">&times;</button>
            </div>
            <form id="edit-word-form" method="POST" action="" class="space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label for="edit-word-input" class="block text-xs font-semibold text-gray-600 mb-1">Word / Prompt</label>
                    <input type="text" id="edit-word-input" name="word" required maxlength="50" class="studio-input w-full px-3.5 py-2.5 text-sm font-bold">
                </div>
                <div>
                    <label for="edit-word-diff" class="block text-xs font-semibold text-gray-600 mb-1">Difficulty</label>
                    <select id="edit-word-diff" name="difficulty" class="studio-input w-full px-3.5 py-2.5 text-sm font-bold bg-white">
                        <option value="easy">Easy</option>
                        <option value="medium">Medium</option>
                        <option value="hard">Hard</option>
                    </select>
                </div>
                <div>
                    <label for="edit-word-cat" class="block text-xs font-semibold text-gray-600 mb-1">Category</label>
                    <select id="edit-word-cat" name="category" class="studio-input w-full px-3.5 py-2.5 text-sm font-bold bg-white">
                        @foreach($categories as $catSlug => $catLabel)
                            <option value="{{ $catSlug }}">{{ $catLabel }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" onclick="closeEditWordModal()" class="studio-btn bg-white px-4 py-2 text-xs font-bold">Cancel</button>
                    <button type="submit" class="studio-btn bg-pop-yellow hover:bg-yellow-300 px-5 py-2 text-xs font-bold">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        function toggleAllWords(src) {
            document.querySelectorAll('input[name="selected_ids[]"]').forEach(cb => cb.checked = src.checked);
        }

        async function submitBulkWords() {
            const ids = Array.from(document.querySelectorAll('input[name="selected_ids[]"]:checked')).map(cb => cb.value);
            const act = document.getElementById('bulk_action_sel').value;
            if (!ids.length) return dgAlert('Please select at least one word first.', { title: 'No Words Selected' });
            if (!act) return dgAlert('Please choose a bulk action from the dropdown.', { title: 'No Action Selected' });
            if (act === 'delete') {
                const ok = await dgConfirm(`Delete ${ids.length} selected word(s)?`, {
                    title: 'Delete Words',
                    confirmText: 'Delete',
                    tone: 'danger',
                });
                if (!ok) return;
            }
            document.getElementById('ids_json').value = JSON.stringify(ids);
            document.getElementById('bulk_form').submit();
        }

        function openEditWordModal(id, word, difficulty, category = 'general') {
            const modal = document.getElementById('edit-word-modal');
            const form = document.getElementById('edit-word-form');
            form.action = @json(url('/admin/words')) + '/' + id;
            document.getElementById('edit-word-input').value = word;
            document.getElementById('edit-word-diff').value = difficulty;
            const catEl = document.getElementById('edit-word-cat');
            if (catEl) catEl.value = category || 'general';
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeEditWordModal() {
            const modal = document.getElementById('edit-word-modal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    </script>
@endpush
