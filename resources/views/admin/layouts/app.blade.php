@php
    $currentAdmin = Auth::guard('admin')->user();
    $studioSettings = \App\Models\Setting::cached();
    $maintenanceActive = ($studioSettings['maintenance_mode'] ?? '0') === '1';
    $siteTitle = $studioSettings['site_name'] ?? 'Draw & Guess';
    $livePlayingCount = \App\Models\Room::query()->where('status', \App\Enums\RoomStatus::Playing)->count();
    $totalRoomsCount = \App\Models\Room::query()->count();

    $navGroups = [
        [
            'heading' => 'Overview',
            'items' => [
                ['label' => 'Dashboard', 'route' => 'admin.dashboard', 'pattern' => 'admin.dashboard', 'icon' => 'layout'],
            ],
        ],
        [
            'heading' => 'Live Operations',
            'items' => [
                ['label' => 'Rooms & Matches', 'route' => 'admin.rooms.index', 'pattern' => 'admin.rooms.*', 'icon' => 'grid', 'badge' => $livePlayingCount > 0 ? $livePlayingCount.' live' : ($totalRoomsCount > 0 ? (string) $totalRoomsCount : null), 'badgeColor' => $livePlayingCount > 0 ? 'bg-pop-green' : 'bg-gray-100'],
                ['label' => 'Players & Kick', 'route' => 'admin.players.index', 'pattern' => 'admin.players.*', 'icon' => 'users'],
            ],
        ],
        [
            'heading' => 'Content & Media',
            'items' => [
                ['label' => 'Site Content & CMS', 'route' => 'admin.cms.index', 'pattern' => 'admin.cms.*', 'icon' => 'file'],
                ['label' => 'Theme & Customize', 'route' => 'admin.customize.index', 'pattern' => 'admin.customize.*', 'icon' => 'palette'],
                ['label' => 'Vocabulary', 'route' => 'admin.words.index', 'pattern' => 'admin.words.*', 'icon' => 'book'],
                ['label' => 'Avatars', 'route' => 'admin.avatars.index', 'pattern' => 'admin.avatars.*', 'icon' => 'smile'],
                ['label' => 'Audio & SFX', 'route' => 'admin.music.index', 'pattern' => 'admin.music.*', 'icon' => 'music'],
                ['label' => 'PWA & App Icons', 'route' => 'admin.pwa.index', 'pattern' => 'admin.pwa.*', 'icon' => 'smartphone'],
            ],
        ],
        [
            'heading' => 'System',
            'items' => [
                ['label' => 'Timing Controls', 'route' => 'admin.timing.index', 'pattern' => 'admin.timing.*', 'icon' => 'clock'],
                ['label' => 'Game Settings', 'route' => 'admin.settings.index', 'pattern' => 'admin.settings.*', 'icon' => 'sliders', 'badge' => $maintenanceActive ? 'MAINT' : null, 'badgeColor' => 'bg-pop-red'],
                ['label' => 'Feedback Inbox', 'route' => 'admin.feedbacks.index', 'pattern' => 'admin.feedbacks.*', 'icon' => 'inbox'],
                ['label' => 'Admins & Security', 'route' => 'admin.profile.edit', 'pattern' => 'admin.profile.*', 'icon' => 'shield'],
            ],
        ],
    ];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Admin Studio') - {{ $siteTitle }}</title>
    @php $adminPwaV = (string) ($studioSettings['pwa_icon_version'] ?? '1'); @endphp
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('assets/pwa/favicon-32x32.png') }}?v={{ $adminPwaV }}">
    <link rel="shortcut icon" href="{{ asset('assets/pwa/favicon.png') }}?v={{ $adminPwaV }}" type="image/png">
    <link rel="apple-touch-icon" href="{{ asset('assets/pwa/apple-touch-icon.png') }}?v={{ $adminPwaV }}">
    <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@400;500;600;700&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Fredoka', 'sans-serif'],
                        mono: ['JetBrains Mono', 'monospace'],
                    },
                    colors: {
                        paper: '#fdfbf7',
                        ink: '#1e1e1e',
                        pop: {
                            yellow: '#ffeb3b',
                            blue: '#4fc3f7',
                            pink: '#ff80ab',
                            purple: '#ce93d8',
                            green: '#b9f6ca',
                            red: '#ff8a80',
                            orange: '#ffb74d',
                        },
                    },
                },
            },
        };
    </script>
    <style>
        body {
            background-color: #fdfbf7;
            background-image: radial-gradient(#e5e7eb 1.5px, transparent 1.5px), radial-gradient(#e5e7eb 1.5px, transparent 1.5px);
            background-size: 24px 24px;
            background-position: 0 0, 12px 12px;
            color: #1e1e1e;
            font-family: 'Fredoka', sans-serif;
        }
        .studio-card {
            background: #ffffff;
            border: 2px solid #1e1e1e;
            border-radius: 16px;
            box-shadow: 4px 4px 0px #1e1e1e;
        }
        .studio-btn {
            border: 2px solid #1e1e1e;
            border-radius: 10px;
            box-shadow: 3px 3px 0px #1e1e1e;
            transition: transform 0.12s ease, box-shadow 0.12s ease, background-color 0.12s ease;
        }
        .studio-btn:hover {
            transform: translate(-1px, -1px);
            box-shadow: 4px 4px 0px #1e1e1e;
        }
        .studio-btn:active {
            transform: translate(2px, 2px);
            box-shadow: 1px 1px 0px #1e1e1e;
        }
        .studio-input {
            background: #f8f9fa;
            border: 2px solid #1e1e1e;
            border-radius: 10px;
            transition: background-color 0.15s ease, box-shadow 0.15s ease;
        }
        .studio-input:focus {
            background: #ffffff;
            outline: none;
            box-shadow: 3px 3px 0px #1e1e1e;
        }
        .tabular-nums { font-variant-numeric: tabular-nums; }
        .no-scrollbar::-webkit-scrollbar { display: none; }
    </style>
    @stack('head')
</head>
<body class="min-h-screen flex text-ink antialiased">

    <!-- Mobile Drawer Backdrop -->
    <div id="admin-drawer-backdrop" onclick="toggleAdminDrawer(false)" class="fixed inset-0 z-40 bg-black/40 backdrop-blur-[2px] hidden lg:hidden"></div>

    <!-- Left Sidebar (Persistent Desktop + Slide-in Mobile) -->
    <aside id="admin-sidebar" class="fixed inset-y-0 left-0 z-50 w-64 bg-white border-r-2 border-ink flex flex-col transform -translate-x-full lg:translate-x-0 lg:sticky lg:top-0 lg:h-screen transition-transform duration-200">
        <!-- Brand -->
        <div class="px-5 py-4 border-b-2 border-ink flex items-center justify-between bg-paper">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5 group">
                <span class="w-8 h-8 rounded-lg bg-pop-yellow border-2 border-ink flex items-center justify-center shadow-[2px_2px_0px_#1e1e1e] font-bold text-sm">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                </span>
                <div>
                    <div class="font-bold text-base leading-none tracking-tight">{{ $siteTitle }}</div>
                    <div class="font-mono text-[10px] font-bold text-gray-500 mt-0.5">Admin Studio</div>
                </div>
            </a>
            <button type="button" onclick="toggleAdminDrawer(false)" class="lg:hidden p-1.5 rounded-lg border-2 border-ink bg-white hover:bg-gray-100" aria-label="Close navigation">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <!-- Navigation Links -->
        <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-5 no-scrollbar">
            @foreach($navGroups as $group)
                <div>
                    <div class="px-3 mb-1.5 text-[11px] font-semibold text-gray-500">{{ $group['heading'] }}</div>
                    <div class="space-y-1">
                        @foreach($group['items'] as $item)
                            @php $active = request()->routeIs($item['pattern']); @endphp
                            <a href="{{ route($item['route']) }}"
                               class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl text-sm font-semibold border-2 transition-colors {{ $active ? 'bg-pop-yellow border-ink text-ink shadow-[2px_2px_0px_#1e1e1e]' : 'border-transparent text-gray-700 hover:bg-gray-100 hover:text-ink' }}">
                                <span class="flex items-center gap-2.5 min-w-0">
                                    <span class="w-4 h-4 shrink-0 text-current">
                                        @switch($item['icon'])
                                            @case('layout')
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>
                                                @break
                                            @case('grid')
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
                                                @break
                                            @case('users')
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path stroke-linecap="round" stroke-linejoin="round" d="M23 21v-2a4 4 0 00-3-3.87m-4-12a4 4 0 010 7.75"/></svg>
                                                @break
                                            @case('file')
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="8" y1="13" x2="16" y2="13"/><line x1="8" y1="17" x2="16" y2="17"/></svg>
                                                @break
                                            @case('palette')
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21a9 9 0 1 1 9-9c0 2.5-1.5 3.5-3 3.5h-1.8a1.5 1.5 0 0 0-1.4 2c.3.8.2 1.8-.3 2.5-.6.7-1.4 1-2.5 1Z"/><circle cx="7.5" cy="10.5" r="1"/><circle cx="12" cy="7.5" r="1"/><circle cx="16.5" cy="10.5" r="1"/></svg>
                                                @break
                                            @case('book')
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 19.5A2.5 2.5 0 016.5 17H20"/><path stroke-linecap="round" stroke-linejoin="round" d="M6.5 2H20v20H6.5A2.5 2.5 0 014 19.5v-15A2.5 2.5 0 016.5 2z"/></svg>
                                                @break
                                            @case('smile')
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path stroke-linecap="round" d="M8 14s1.5 2 4 2 4-2 4-2"/><line x1="9" y1="9" x2="9.01" y2="9"/><line x1="15" y1="9" x2="15.01" y2="9"/></svg>
                                                @break
                                            @case('music')
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/></svg>
                                                @break
                                            @case('smartphone')
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><rect x="6" y="2" width="12" height="20" rx="2"/><line x1="12" y1="18" x2="12.01" y2="18"/></svg>
                                                @break
                                            @case('sliders')
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><line x1="4" y1="21" x2="4" y2="14"/><line x1="4" y1="10" x2="4" y2="3"/><line x1="12" y1="21" x2="12" y2="12"/><line x1="12" y1="8" x2="12" y2="3"/><line x1="20" y1="21" x2="20" y2="16"/><line x1="20" y1="12" x2="20" y2="3"/><line x1="1" y1="14" x2="7" y2="14"/><line x1="9" y1="8" x2="15" y2="8"/><line x1="17" y1="16" x2="23" y2="16"/></svg>
                                                @break
                                            @case('clock')
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><polyline points="12 7 12 12 15.5 14"/></svg>
                                                @break
                                            @case('inbox')
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/></svg>
                                                @break
                                            @case('shield')
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                                                @break
                                        @endswitch
                                    </span>
                                    <span class="truncate">{{ $item['label'] }}</span>
                                </span>
                                @if(!empty($item['badge']))
                                    <span class="font-mono text-[10px] font-bold px-1.5 py-0.5 rounded border border-ink {{ $item['badgeColor'] }} shrink-0">{{ $item['badge'] }}</span>
                                @endif
                            </a>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </nav>

        <!-- Account Footer -->
        <div class="p-4 border-t-2 border-ink bg-paper space-y-2.5">
            <div class="flex items-center justify-between gap-2 px-2">
                <div class="min-w-0">
                    <div class="text-xs font-bold truncate">{{ $currentAdmin?->username ?? 'Admin' }}</div>
                    <div class="font-mono text-[10px] text-gray-500">Operator Session</div>
                </div>
                <a href="{{ route('lobby') }}" target="_blank" rel="noopener" class="text-xs font-semibold px-2.5 py-1 rounded-lg border border-ink bg-white hover:bg-pop-blue transition-colors inline-flex items-center gap-1" title="Open Game Lobby">
                    <span>Lobby</span>
                    <x-icon name="external-link" class="w-3 h-3 shrink-0" />
                </a>
            </div>
            <form method="POST" action="{{ route('admin.logout') }}">
                @csrf
                <button type="submit" class="w-full studio-btn bg-red-600 hover:bg-pop-red text-ink py-2 px-3 text-xs font-bold flex items-center justify-center gap-2">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4m7 14l5-5-5-5m5 5H9"/></svg>
                    Sign Out
                </button>
            </form>
        </div>
    </aside>

    <!-- Main Column -->
    <div class="flex-1 min-w-0 flex flex-col">
        <!-- Sticky Top Bar -->
        <header class="sticky top-0 z-30 bg-white/95 backdrop-blur-sm border-b-2 border-ink px-4 sm:px-6 lg:px-8 py-3.5 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3 min-w-0">
                <button type="button" onclick="toggleAdminDrawer(true)" class="lg:hidden studio-btn bg-pop-yellow p-2 shrink-0" aria-label="Open navigation">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                <div class="min-w-0">
                    <h1 class="text-lg sm:text-xl font-bold tracking-tight truncate">@yield('page_title', 'Dashboard')</h1>
                    @hasSection('page_subtitle')
                        <p class="text-xs text-gray-500 font-medium truncate">@yield('page_subtitle')</p>
                    @endif
                </div>
            </div>

            <div class="flex items-center gap-2.5 shrink-0">
                @if($maintenanceActive)
                    <a href="{{ route('admin.settings.index') }}" class="hidden sm:inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-pop-red border-2 border-ink text-xs font-bold">
                        <span class="w-2 h-2 rounded-full bg-ink"></span> Maintenance On
                    </a>
                @endif
                @yield('header_actions')
            </div>
        </header>

        <!-- Content Area -->
        <main class="flex-1 p-4 sm:p-6 lg:p-8 max-w-[1440px] w-full mx-auto">
            @if(session('msg') || session('success'))
                <div id="admin-flash-success" class="mb-6 bg-pop-green border-2 border-ink rounded-xl px-4 py-3 shadow-[3px_3px_0px_#1e1e1e] flex items-center justify-between gap-3 text-sm font-bold">
                    <div class="flex items-center gap-2.5">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>{{ session('msg') ?? session('success') }}</span>
                    </div>
                    <button type="button" onclick="this.parentElement.remove()" class="text-ink/60 hover:text-ink text-lg leading-none px-1">&times;</button>
                </div>
            @endif

            @php $adminError = session('error') ?? ($errors->any() ? $errors->first() : null); @endphp
            @if($adminError)
                <div class="mb-6 bg-pop-red border-2 border-ink rounded-xl px-4 py-3 shadow-[3px_3px_0px_#1e1e1e] flex items-center justify-between gap-3 text-sm font-bold">
                    <div class="flex items-center gap-2.5">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86l-7.5 13A1.5 1.5 0 004.09 19h15.82a1.5 1.5 0 001.3-2.14l-7.5-13a1.5 1.5 0 00-2.42 0z"/></svg>
                        <span>{{ $adminError }}</span>
                    </div>
                    <button type="button" onclick="this.parentElement.remove()" class="text-ink/60 hover:text-ink text-lg leading-none px-1">&times;</button>
                </div>
            @endif

            @yield('content')
        </main>
    </div>

    <script src="{{ asset('js/dialog.js') }}?v={{ filemtime(public_path('js/dialog.js')) }}"></script>
    <script>
        function toggleAdminDrawer(open) {
            const sidebar = document.getElementById('admin-sidebar');
            const backdrop = document.getElementById('admin-drawer-backdrop');
            if (!sidebar || !backdrop) return;
            if (open) {
                sidebar.classList.remove('-translate-x-full');
                backdrop.classList.remove('hidden');
            } else {
                sidebar.classList.add('-translate-x-full');
                backdrop.classList.add('hidden');
            }
        }
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') toggleAdminDrawer(false);
        });
    </script>
    @stack('scripts')
</body>
</html>
