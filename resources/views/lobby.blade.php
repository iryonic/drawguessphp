<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>{{ $settings['site_name'] ?? 'Draw & Guess' }} - Creative Drawing Party</title>
    <script src="https://cdn.tailwindcss.com"></script>

    <meta name="description" content="{{ $settings['cms_meta_description'] ?? 'Draw & Guess Royale — the free real-time multiplayer drawing and guessing game.' }}">
    <meta name="keywords" content="{{ $settings['cms_meta_keywords'] ?? 'draw and guess, multiplayer drawing game' }}">
    <meta name="author" content="{{ $settings['cms_footer_author'] ?? 'Irfan Manzoor' }}">
    @include('partials.pwa_head')
    <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@400;500;600;700&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
    <script>
        const APP_ROOT = @json(rtrim(url('/'), '/') . '/');
    </script>
    <script src="{{ asset('js/pwa.js') }}?v={{ filemtime(public_path('js/pwa.js')) }}"></script>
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
                            orange: '#ffb74d',
                            red: '#ff8a80'
                        }
                    }
                }
            }
        }
    </script>
    <style>
        body {
            background-color: #fdfbf7;
            background-image: radial-gradient(#e5e7eb 1.4px, transparent 1.4px), radial-gradient(#e5e7eb 1.4px, transparent 1.4px);
            background-size: 24px 24px;
            background-position: 0 0, 12px 12px;
            color: #1e1e1e;
            overflow-x: hidden;
        }
        .fun-card {
            background: #ffffff;
            border: 3px solid #1e1e1e;
            box-shadow: 8px 8px 0px #1e1e1e;
            border-radius: 1.5rem;
        }
        .fun-input {
            background: #f8f9fa;
            border: 2.5px solid #1e1e1e;
            border-radius: 0.9rem;
            box-shadow: 3px 3px 0px #e5e7eb;
            transition: background-color 0.15s ease, box-shadow 0.15s ease, transform 0.15s ease;
        }
        .fun-input:focus {
            background: #ffffff;
            box-shadow: 3px 3px 0px #1e1e1e;
            transform: translate(-1px, -1px);
            outline: none;
        }
        .btn-pop {
            border: 2.5px solid #1e1e1e;
            box-shadow: 4px 4px 0px #1e1e1e;
            transition: transform 0.12s ease, box-shadow 0.12s ease, background-color 0.12s ease;
        }
        .btn-pop:hover {
            transform: translate(-1px, -1px);
            box-shadow: 5px 5px 0px #1e1e1e;
        }
        .btn-pop:active {
            transform: translate(2px, 2px);
            box-shadow: 1px 1px 0px #1e1e1e;
        }
        .marker-highlight { position: relative; white-space: nowrap; z-index: 1; }
        .marker-highlight::before {
            content: '';
            position: absolute;
            bottom: 4px;
            left: -4px;
            right: -4px;
            height: 11px;
            background: #ffeb3b;
            z-index: -1;
            transform: rotate(-1.5deg);
            border-radius: 4px;
        }
        .avatar-tile {
            border: 2.5px solid #e5e7eb;
            min-width: 54px;
            min-height: 54px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.65rem;
            border-radius: 1rem;
            background: #ffffff;
            cursor: pointer;
            transition: transform 0.15s ease, border-color 0.15s ease, background-color 0.15s ease, box-shadow 0.15s ease;
        }
        @media (min-width: 640px) {
            .avatar-tile {
                min-width: 62px;
                min-height: 62px;
                font-size: 1.95rem;
            }
        }
        .avatar-tile:hover { transform: translateY(-2px); border-color: #1e1e1e; }
        .avatar-tile.selected {
            border-color: #1e1e1e;
            background: #0dc240ff;
            box-shadow: 3px 3px 0px #1e1e1e;
            transform: translate(-1px, -2px);
        }
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { scrollbar-width: none; }
    </style>
    @include('partials.theme_styles')
</head>
<body class="min-h-[100dvh] flex flex-col justify-between px-3 py-5 sm:px-6 sm:py-8">
    <!-- Connection Lost Banner -->
    <div id="conn-lost-banner" class="fixed top-0 left-0 right-0 z-[200] bg-red-600 text-white py-2 px-4 flex items-center justify-center gap-2 transform -translate-y-full transition-transform duration-300 font-bold text-xs sm:text-sm">
        <span class="animate-pulse">⚠️</span> Connection Lost. Reconnecting...
    </div>

    <div class="w-full max-w-lg mx-auto my-auto z-10 flex flex-col items-center gap-5 sm:gap-7">

        <!-- Hero Header -->
        <header class="text-center space-y-2 sm:space-y-3 px-2">
            @php
                $rawLobbyLogo = trim((string) ($settings['brand_logo_url'] ?? ''));
                $lobbyLogoSrc = $rawLobbyLogo === ''
                    ? ''
                    : (preg_match('/^https?:\/\//i', $rawLobbyLogo) ? $rawLobbyLogo : asset(ltrim($rawLobbyLogo, '/')));
            @endphp
            @if($lobbyLogoSrc !== '')
                <div class="flex justify-center">
                    <img src="{{ $lobbyLogoSrc }}" alt="{{ $settings['site_name'] ?? 'Draw & Guess' }}" class="h-12 sm:h-16 w-auto object-contain rounded-xl border-2 border-ink bg-white px-2.5 py-1 shadow-[4px_4px_0px_#1e1e1e]">
                </div>
            @endif
            <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full border-2 border-ink bg-pop-orange text-ink text-[11px] sm:text-xs font-black tracking-wide transform -rotate-1 shadow-[3px_3px_0px_#1e1e1e]">
                <span>🖊️</span>
                <span>{{ $settings['cms_hero_badge'] ?? ($settings['site_name'] ?? 'Draw & Guess') }}</span>
            </div>
            <h1 class="text-4xl sm:text-6xl font-black leading-[1.08] tracking-tight text-ink">
                {{ $settings['cms_hero_title'] ?? 'Draw.' }} <span class="marker-highlight">{{ $settings['cms_hero_highlight'] ?? 'Guess.' }}</span>
                @if(!empty(trim((string) ($settings['cms_hero_subtitle'] ?? 'Play with friends'))))
                    <span class="block text-xl sm:text-3xl font-bold text-ink/50 mt-1">{{ $settings['cms_hero_subtitle'] ?? 'Play with friends' }}</span>
                @endif
            </h1>
        </header>

        <!-- Main Lobby Card -->
        <main class="fun-card w-full p-4 sm:p-7 bg-white">
            @if(($settings['maintenance_mode'] ?? '0') === '1')
                <div class="bg-pop-red/40 border-2 border-ink text-ink p-3 rounded-xl mb-4 text-xs sm:text-sm text-center font-bold">
                    🚧 {{ $settings['maintenance_message'] ?? 'Maintenance in progress.' }}
                </div>
            @elseif(!empty(trim((string) ($settings['announcement_banner'] ?? ''))))
                <div class="bg-pop-yellow/90 border-2 border-ink text-ink p-3 rounded-xl mb-4 text-xs sm:text-sm text-center font-bold">
                    📣 {{ $settings['announcement_banner'] }}
                </div>
            @endif

            <!-- Invite Banner -->
            <div id="invite-banner" class="hidden bg-pop-blue/25 border-2 border-ink text-ink px-3.5 py-2.5 rounded-xl mb-4 text-xs sm:text-sm font-bold flex items-center justify-between gap-2">
                <span>Joining room <strong id="invite-code-badge" class="font-mono bg-white px-1.5 py-0.5 rounded border border-ink"></strong> — enter a nickname below!</span>
            </div>

            <!-- Error Banner -->
            <div id="error-msg" class="hidden bg-red-50 border-2 border-red-600 text-red-700 p-3 rounded-xl mb-4 text-xs sm:text-sm text-center font-bold">
                🚫 <span id="error-text">Nickname required!</span>
            </div>

            <div id="setup-form" class="space-y-5">
                <!-- Avatar Picker -->
                <div>
                    <div class="flex justify-between items-center px-0.5 mb-2">
                        <label class="text-xs font-black text-ink/70 uppercase tracking-wider">Pick Your Avatar</label>
                        <div class="hidden sm:flex items-center gap-1">
                            <button type="button" id="avatar-scroll-left" class="w-6 h-6 rounded-md border border-ink/30 hover:border-ink hover:bg-pop-yellow text-xs font-bold flex items-center justify-center" aria-label="Scroll avatars left">&lsaquo;</button>
                            <button type="button" id="avatar-scroll-right" class="w-6 h-6 rounded-md border border-ink/30 hover:border-ink hover:bg-pop-yellow text-xs font-bold flex items-center justify-center" aria-label="Scroll avatars right">&rsaquo;</button>
                        </div>
                        <span class="sm:hidden text-[10px] font-bold text-ink/45">Swipe &rarr;</span>
                    </div>
                    <div class="flex gap-2 sm:gap-2.5 overflow-x-auto pb-2 pt-1 px-0.5 no-scrollbar scroll-smooth" id="avatar-list"></div>
                    <input type="hidden" id="selected-avatar" value="🐱">
                </div>

                <!-- Nickname with Live Avatar Badge -->
                <div>
                    <label for="username" class="block text-xs font-black text-ink/70 uppercase tracking-wider px-0.5 mb-1.5">Nickname</label>
                    <div class="flex items-center gap-2.5">
                        <div id="lobby-selected-avatar-preview" class="w-12 h-12 sm:w-14 sm:h-14 shrink-0 rounded-xl border-[2.5px] border-ink bg-pop-yellow/35 shadow-[3px_3px_0px_#1e1e1e] flex items-center justify-center text-2xl sm:text-3xl select-none">
                            🐱
                        </div>
                        <input type="text" id="username"
                            class="fun-input flex-1 min-w-0 px-3.5 sm:px-5 py-2.5 sm:py-3.5 text-base sm:text-xl font-black text-ink placeholder:text-gray-400"
                            maxlength="15"
                            autocomplete="nickname"
                            placeholder="NICKNAME">
                    </div>
                </div>

                @php
                    $allowRoomCreation = ($settings['allow_room_creation'] ?? '1') === '1';
                    $allowPublicRooms = ($settings['allow_public_rooms'] ?? '1') === '1';
                @endphp

                <!-- Primary Actions -->
                <div class="space-y-3.5 pt-1">
                    @if($allowRoomCreation && $allowPublicRooms)
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            <button type="button" id="lobby-create-btn" onclick="openCreateModal()"
                                class="w-full btn-pop bg-pop-blue hover:bg-sky-300 font-black py-3.5 sm:py-4 rounded-xl sm:rounded-2xl text-sm sm:text-base uppercase tracking-wider flex items-center justify-center gap-2">
                                <span>🎨</span>
                                <span>{{ $settings['cms_lobby_create_btn'] ?? 'Create Room' }}</span>
                            </button>
                            <button type="button" id="lobby-quickplay-btn" onclick="quickPlay()"
                                class="w-full btn-pop bg-pop-green hover:bg-green-300 font-black py-3.5 sm:py-4 rounded-xl sm:rounded-2xl text-sm sm:text-base uppercase tracking-wider flex items-center justify-center gap-2">
                                <span>⚡</span>
                                <span>Quick Play</span>
                            </button>
                        </div>
                    @elseif($allowRoomCreation)
                        <button type="button" id="lobby-create-btn" onclick="openCreateModal()"
                            class="w-full btn-pop bg-pop-blue hover:bg-sky-300 font-black py-3.5 sm:py-4 rounded-xl sm:rounded-2xl text-sm sm:text-base uppercase tracking-wider flex items-center justify-center gap-2">
                            <span>🎨</span>
                            <span>{{ $settings['cms_lobby_create_btn'] ?? 'Create Room' }}</span>
                        </button>
                    @elseif($allowPublicRooms)
                        <button type="button" id="lobby-quickplay-btn" onclick="quickPlay()"
                            class="w-full btn-pop bg-pop-green hover:bg-green-300 font-black py-3.5 sm:py-4 rounded-xl sm:rounded-2xl text-sm sm:text-base uppercase tracking-wider flex items-center justify-center gap-2">
                            <span>⚡</span>
                            <span>Quick Play</span>
                        </button>
                        <p class="text-[11px] font-bold text-ink/55 text-center">New room creation is temporarily paused by admin.</p>
                    @else
                        <div class="bg-paper border-2 border-dashed border-ink/25 rounded-xl p-3 text-center text-xs font-bold text-ink/60">
                            Room creation is paused by administrator — join an active room with a code below.
                        </div>
                    @endif

                    <div class="flex items-center gap-3 py-0.5">
                        <div class="h-0.5 flex-1 bg-ink/10"></div>
                        <span class="text-[11px] font-black text-ink/45 uppercase tracking-widest">Or Join Room</span>
                        <div class="h-0.5 flex-1 bg-ink/10"></div>
                    </div>

                    <div class="flex flex-col sm:flex-row gap-2.5">
                        <input type="text" id="room-code-input"
                            class="fun-input flex-1 min-w-0 px-4 py-3 text-center uppercase tracking-[0.22em] font-mono font-black text-base sm:text-lg placeholder:text-gray-400"
                            maxlength="10"
                            placeholder="ROOM CODE">
                        <button type="button" id="lobby-join-btn" onclick="joinRoom()"
                            class="btn-pop w-full sm:w-auto px-7 py-3 bg-pop-pink hover:bg-pink-300 font-black rounded-xl text-base uppercase tracking-wider shrink-0">
                            {{ $settings['cms_lobby_join_btn'] ?? 'Join' }}
                        </button>
                    </div>
                </div>
            </div>
        </main>

        @if($allowPublicRooms)
            <!-- Open Public Rooms Browser -->
            <section id="public-rooms-panel" class="fun-card w-full p-4 sm:p-6 bg-white space-y-3.5">
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2 min-w-0">
                        <span class="w-2.5 h-2.5 rounded-full bg-green-500 border border-ink shrink-0"></span>
                        <h2 class="font-black text-sm sm:text-base uppercase tracking-wider text-ink truncate">Open Public Rooms</h2>
                        <span id="public-rooms-count" class="font-mono text-[11px] font-black px-2 py-0.5 rounded-md bg-pop-yellow border border-ink tabular-nums">0</span>
                    </div>
                    <button type="button" onclick="loadPublicRooms(true)" class="px-2.5 py-1 rounded-lg border-2 border-ink bg-paper hover:bg-pop-blue/40 text-xs font-black transition-colors shrink-0">
                        ↻ Refresh
                    </button>
                </div>

                <div id="public-rooms-list" class="space-y-2.5 max-h-64 overflow-y-auto no-scrollbar">
                    <div class="text-center py-5 text-xs font-bold text-ink/45 bg-paper border-2 border-dashed border-ink/15 rounded-xl">
                        Scanning open public lobbies...
                    </div>
                </div>
            </section>
        @endif

        <!-- Footer -->
        <footer class="flex flex-col items-center gap-2.5 text-ink font-bold text-center px-2">
            <div class="flex flex-wrap items-center justify-center gap-x-4 gap-y-1.5 text-xs sm:text-sm text-ink/70">
                @if(($settings['cms_show_admin_link'] ?? '1') === '1')
                    <a href="{{ route('admin.dashboard') }}" class="hover:text-ink hover:underline transition-colors">Admin</a>
                @endif
                @if(($settings['cms_show_how_to_play_link'] ?? '1') === '1')
                    <span class="text-ink/25">&bull;</span>
                    <a href="{{ route('how-to-play') }}" class="hover:text-ink hover:underline transition-colors">How to Play</a>
                @endif
                @if(($settings['cms_show_feedback_link'] ?? '1') === '1')
                    <span class="text-ink/25">&bull;</span>
                    <a href="{{ route('feedback.create') }}" class="hover:text-ink hover:underline transition-colors">Feedback</a>
                @endif
                @foreach(($footer_pages ?? collect()) as $cmsLink)
                    <span class="text-ink/25">&bull;</span>
                    <a href="{{ route('page.show', $cmsLink->slug) }}" class="hover:text-ink hover:underline transition-colors">{{ $cmsLink->title }}</a>
                @endforeach
                @if(($settings['cms_show_pwa_prompt'] ?? '1') === '1')
                    <span class="text-ink/25">&bull;</span>
                    <button type="button" onclick="showPwaPrompt()" class="hover:text-ink hover:underline inline-flex items-center gap-1 text-ink font-black transition-colors">
                        <span>📲</span> Install App
                    </button>
                @endif
            </div>
            @if(!empty(trim((string) ($settings['cms_footer_author'] ?? 'irfan manzoor'))))
                <p class="text-[10px] tracking-widest font-bold uppercase text-ink/45">
                    {{ $settings['cms_footer_prefix'] ?? 'designed & developed by' }}
                    <a href="{{ $settings['cms_footer_url'] ?? 'https://irfanmanzoor.in' }}" class="hover:text-ink underline" target="_blank" rel="noopener">{{ $settings['cms_footer_author'] ?? 'irfan manzoor' }}</a>
                </p>
            @endif
        </footer>
    </div>

    <!-- Scripts -->
    <script src="{{ asset('js/dialog.js') }}?v={{ filemtime(public_path('js/dialog.js')) }}"></script>
    <script src="{{ asset('js/sounds.js') }}?v={{ filemtime(public_path('js/sounds.js')) }}"></script>
    <script src="{{ asset('js/lobby.js') }}?v={{ filemtime(public_path('js/lobby.js')) }}"></script>

    <!-- Modals -->
    @if($allowRoomCreation)
        @include('modals.create_room')
    @endif

    @if(($settings['cms_show_pwa_prompt'] ?? '1') === '1')
        <!-- PWA Install Prompt (Hidden by default) -->
        <div id="pwa-install-prompt" class="fixed bottom-4 left-4 right-4 md:left-auto md:right-8 md:w-96 z-[200] hidden">
            <div class="bg-pop-yellow border-[3px] border-ink rounded-2xl p-4 sm:p-5 shadow-[8px_8px_0px_#1e1e1e] flex flex-col gap-3.5">
                <div class="flex items-center gap-3.5">
                    <div class="w-11 h-11 bg-white border-2 border-ink rounded-xl flex items-center justify-center text-2xl shadow-[2px_2px_0px_#1e1e1e] shrink-0">
                        🖊️
                    </div>
                    <div class="flex-1 min-w-0">
                        <h3 class="font-black text-sm uppercase tracking-tight leading-none mb-1">{{ $settings['cms_pwa_title'] ?? 'Install DrawGuess' }}</h3>
                        <p class="text-xs font-bold text-ink/70 leading-snug">{{ $settings['cms_pwa_desc'] ?? 'Add to your home screen for instant full-screen play.' }}</p>
                    </div>
                    <button type="button" id="pwa-close" class="text-xl font-black text-ink/50 hover:text-ink px-1">&times;</button>
                </div>
                <button type="button" id="pwa-install-btn" class="w-full bg-ink text-white font-black py-2.5 rounded-xl text-xs uppercase tracking-widest hover:bg-gray-800 transition-colors">
                    Install Now
                </button>
            </div>
        </div>
    @endif
</body>
</html>
