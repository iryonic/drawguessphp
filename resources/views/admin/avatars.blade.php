@extends('admin.layouts.app')

@section('title', 'Avatar Library')
@section('page_title', 'Avatar Library')
@section('page_subtitle', 'Manage player profile emojis, restore starter sets, or bulk remove items')

@section('content')
    <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
        <!-- Import & Starter Packs -->
        <div class="lg:col-span-1 space-y-6">
            <div class="studio-card p-5 space-y-4">
                <div>
                    <h2 class="text-base font-bold">Add Avatars</h2>
                    <p class="text-xs text-gray-500">Paste single or composite emojis (spaces or commas optional)</p>
                </div>

                <form method="POST" action="{{ route('admin.avatars.store') }}" class="space-y-4">
                    @csrf
                    <textarea id="emoji_input" name="emoji_input" rows="3" required
                        placeholder="🦄 🦊 👨‍👩‍👧 🦖"
                        class="studio-input w-full p-3 text-2xl font-bold resize-none"></textarea>

                    <button type="submit" name="add_avatars" class="w-full studio-btn bg-pop-blue hover:bg-blue-300 text-ink font-bold py-2.5 text-sm">
                        Import Avatars
                    </button>
                </form>

                <!-- Quick Theme Append Buttons -->
                <div class="pt-3 border-t-2 border-gray-100">
                    <div class="text-xs font-semibold text-gray-500 mb-2">Quick-fill themed emojis</div>
                    <div class="grid grid-cols-2 gap-2">
                        <button type="button" onclick="appendEmojiPack('🦊 🐻 🐯 🐼 🐨 🐙 🦖 🐝')" class="px-2.5 py-1.5 rounded-lg border border-ink bg-paper hover:bg-pop-green text-xs font-bold">Animals</button>
                        <button type="button" onclick="appendEmojiPack('👽 👾 🤖 🚀 🛸 🌙 ⭐ ☄️')" class="px-2.5 py-1.5 rounded-lg border border-ink bg-paper hover:bg-pop-purple text-xs font-bold">Sci-Fi</button>
                        <button type="button" onclick="appendEmojiPack('🍕 🍔 🌮 🍩 🥑 🍓 🧁 🍿')" class="px-2.5 py-1.5 rounded-lg border border-ink bg-paper hover:bg-pop-yellow text-xs font-bold">Food</button>
                        <button type="button" onclick="appendEmojiPack('👻 🎃 🧙 🧛 🧟 💀 🦇 🕸️')" class="px-2.5 py-1.5 rounded-lg border border-ink bg-paper hover:bg-pop-pink text-xs font-bold">Spooky</button>
                    </div>
                </div>

                <form method="POST" action="{{ route('admin.avatars.restore') }}" class="pt-3 border-t-2 border-gray-100">
                    @csrf
                    <button type="submit" name="restore_defaults" class="w-full studio-btn bg-white hover:bg-pop-yellow text-ink font-bold py-2 text-xs">
                        Restore Default Starter Pack (28)
                    </button>
                </form>
            </div>
        </div>

        <!-- Gallery -->
        <div class="lg:col-span-3">
            <form method="POST" action="{{ route('admin.avatars.bulk-destroy') }}">
                @csrf
                @method('DELETE')
                <div class="studio-card overflow-hidden">
                    <div class="px-5 py-3.5 border-b-2 border-ink bg-paper flex flex-wrap justify-between items-center gap-3">
                        <div class="flex items-center gap-4">
                            <h2 class="text-base font-bold text-ink">
                                Avatar Gallery
                                <span class="font-mono text-xs bg-pop-yellow px-2 py-0.5 rounded border border-ink ml-1 tabular-nums">{{ $res->count() }}</span>
                            </h2>
                            <label class="inline-flex items-center gap-2 cursor-pointer select-none">
                                <input type="checkbox" id="avatar-select-all" class="w-4 h-4 rounded border-2 border-ink accent-ink">
                                <span class="text-xs font-bold text-gray-600">Select all</span>
                            </label>
                        </div>

                        <button type="submit" name="delete_action" data-confirm="Remove selected avatars from the library?" data-confirm-title="Delete Avatars" data-confirm-label="Delete"
                            class="studio-btn bg-pop-red hover:bg-red-300 text-ink px-4 py-1.5 text-xs font-bold">
                            Delete Selected
                        </button>
                    </div>

                    <div class="p-5 grid grid-cols-4 sm:grid-cols-6 md:grid-cols-8 lg:grid-cols-9 gap-3 max-h-[600px] overflow-y-auto">
                        @forelse($res as $row)
                            <label class="group relative aspect-square bg-paper border-2 border-gray-200 hover:border-ink has-[:checked]:border-ink has-[:checked]:bg-pop-yellow/40 rounded-xl flex items-center justify-center text-3xl cursor-pointer transition-colors select-none">
                                <input type="checkbox" name="selected_ids[]" value="{{ $row->id }}"
                                    class="avatar-checkbox absolute top-1.5 left-1.5 w-4 h-4 accent-ink z-10 cursor-pointer">
                                <span>{{ $row->emoji }}</span>
                            </label>
                        @empty
                            <div class="col-span-full py-12 text-center text-sm text-gray-500 font-medium">
                                No avatars saved in database. Click "Restore Default Starter Pack" to seed 28 defaults.
                            </div>
                        @endforelse
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        function appendEmojiPack(emojis) {
            const box = document.getElementById('emoji_input');
            if (!box) return;
            box.value = box.value.trim() ? (box.value.trim() + ' ' + emojis) : emojis;
            box.focus();
        }

        const selectAllAvatars = document.getElementById('avatar-select-all');
        if (selectAllAvatars) {
            selectAllAvatars.addEventListener('change', function () {
                document.querySelectorAll('.avatar-checkbox').forEach(cb => cb.checked = this.checked);
            });
        }
    </script>
@endpush
