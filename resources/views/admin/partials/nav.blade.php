<nav class="bg-white border-b-[3px] border-ink mb-10 sticky top-0 z-50">
    <div class="container mx-auto px-4 flex flex-col sm:flex-row justify-between items-center py-4">
        <div class="flex items-center gap-8 w-full sm:w-auto justify-between sm:justify-start">
            <h1 class="text-xl font-black text-ink tracking-tighter flex items-center gap-2">
                <span class="bg-pop-yellow px-2 py-0.5 rounded border-2 border-ink">ADMIN</span>
                <x-icon name="bolt" class="w-4 h-4 shrink-0 text-ink" />
            </h1>
            
            <div class="hidden md:flex items-center gap-1">
                @php
                    $links = [
                        ['label' => 'Dashboard', 'route' => 'admin.dashboard', 'pattern' => 'admin.dashboard'],
                        ['label' => 'Rooms', 'route' => 'admin.rooms.index', 'pattern' => 'admin.rooms.*'],
                        ['label' => 'Words', 'route' => 'admin.words.index', 'pattern' => 'admin.words.*'],
                        ['label' => 'Avatars', 'route' => 'admin.avatars.index', 'pattern' => 'admin.avatars.*'],
                        ['label' => 'Music', 'route' => 'admin.music.index', 'pattern' => 'admin.music.*'],
                        ['label' => 'Feedbacks', 'route' => 'admin.feedbacks.index', 'pattern' => 'admin.feedbacks.*'],
                        ['label' => 'Profile', 'route' => 'admin.profile.edit', 'pattern' => 'admin.profile.*'],
                    ];
                @endphp
                @foreach($links as $meta)
                    @php $active = request()->routeIs($meta['pattern']); @endphp
                    <a href="{{ route($meta['route']) }}" class="px-4 py-2 rounded-xl text-xs font-black uppercase tracking-widest transition-all {{ $active ? 'bg-ink text-white' : 'text-gray-400 hover:text-ink hover:bg-gray-100' }}">
                        {{ $meta['label'] }}
                    </a>
                @endforeach
            </div>

            <!-- Mobile Menu Toggle (Simplified for now) -->
            <div class="md:hidden">
                 <select onchange="window.location.href=this.value" class="bg-gray-100 border-2 border-ink text-[10px] font-black uppercase px-2 py-1 rounded-lg">
                     <option value="{{ route('admin.dashboard') }}" {{ request()->routeIs('admin.dashboard') ? 'selected' : '' }}>Dashboard</option>
                     <option value="{{ route('admin.rooms.index') }}" {{ request()->routeIs('admin.rooms.*') ? 'selected' : '' }}>Rooms</option>
                     <option value="{{ route('admin.words.index') }}" {{ request()->routeIs('admin.words.*') ? 'selected' : '' }}>Words</option>
                     <option value="{{ route('admin.avatars.index') }}" {{ request()->routeIs('admin.avatars.*') ? 'selected' : '' }}>Avatars</option>
                     <option value="{{ route('admin.music.index') }}" {{ request()->routeIs('admin.music.*') ? 'selected' : '' }}>Music</option>
                     <option value="{{ route('admin.feedbacks.index') }}" {{ request()->routeIs('admin.feedbacks.*') ? 'selected' : '' }}>Feedbacks</option>
                     <option value="{{ route('admin.profile.edit') }}" {{ request()->routeIs('admin.profile.*') ? 'selected' : '' }}>Profile</option>
                     <option value="{{ route('lobby') }}">Game Lobby</option>
                 </select>
            </div>
        </div>

        <div class="flex items-center gap-4 mt-4 sm:mt-0">
            <div class="h-8 w-[2px] bg-gray-100 hidden sm:block"></div>
            <form method="POST" action="{{ route('admin.logout') }}" class="inline">
                @csrf
                <button type="submit" class="border-2 border-ink px-4 py-2 rounded-xl font-black text-[10px] uppercase tracking-widest hover:bg-pop-red active:translate-y-0.5 transition-all shadow-[3px_3px_0px_#000]">
                    Sign Out
                </button>
            </form>
        </div>
    </div>
</nav>
