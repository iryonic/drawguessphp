<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover, interactive-widget=resizes-content">
    @include('partials.pwa_head')
    <title>{{ $settings['site_name'] ?? 'Draw & Guess' }} - Play Time!</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@300;400;600;700&family=JetBrains+Mono:wght@500&display=swap" rel="stylesheet">
    <script>
        @php
            $paletteColors = \App\Models\Setting::paletteColors();
            $defaultDrawColor = in_array('#000000', $paletteColors, true) ? '#000000' : ($paletteColors[0] ?? '#000000');
            $minBrush = max(1, min(15, (int) ($settings['game_min_brush_size'] ?? 1)));
            $maxBrush = max($minBrush + 5, min(80, (int) ($settings['game_max_brush_size'] ?? 40)));
            $defBrush = max($minBrush, min($maxBrush, (int) ($settings['game_default_brush_size'] ?? 5)));
            $reactionEmojis = \App\Models\Setting::reactionEmojis();
            $rawGameLogo = trim((string) ($settings['brand_logo_url'] ?? ''));
            $gameLogoSrc = $rawGameLogo === '' ? '' : (preg_match('/^https?:\/\//i', $rawGameLogo) ? $rawGameLogo : asset(ltrim($rawGameLogo, '/')));
            $gameConfigPayload = [
                'defaultBrushSize' => $defBrush,
                'defaultColor' => $defaultDrawColor,
                'canvasBg' => (string) ($settings['game_canvas_bg'] ?? '#ffffff'),
                'enableDownload' => ($settings['game_enable_download'] ?? '1') === '1',
                'showConfetti' => ($settings['game_show_confetti'] ?? '1') === '1',
                'skipTurnEnabled' => ($settings['skip_turn_enabled'] ?? '1') === '1',
                'chatSfxMode' => \App\Models\Setting::normalizeChatSfxMode((string) ($settings['chat_sfx_mode'] ?? 'enabled')),
                'resultsMusicEnabled' => ($settings['results_music_enabled'] ?? '1') === '1',
                'resultsMusicUrl' => \App\Models\Setting::resolveExistingAudioAsset((string) ($settings['results_music_url'] ?? 'assets/music/results_celebration.wav'), 'assets/music/results_celebration.wav'),
                'resultsMusicVolume' => (float) ($settings['results_music_volume'] ?? 0.45),
                'resultsCountdownSeconds' => max(5, min(180, (int) ($settings['results_countdown_seconds'] ?? 15))),
                'voiceEnabled' => \App\Models\Setting::isVoiceChatEnabled() && (! isset($room) || $room === null || $room->voice_enabled !== false),
                'voiceScope' => (isset($room) && $room !== null && $room->voice_enabled === false)
                    ? 'disabled'
                    : \App\Models\Setting::effectiveVoiceChatScope(),
                'voiceMuteDrawer' => ($settings['voice_mute_drawer'] ?? '1') === '1',
                'voiceMaxParticipants' => max(2, min(40, (int) ($settings['voice_max_participants'] ?? 12))),
                'voiceGuessEnabled' => ($settings['voice_guess_enabled'] ?? '1') === '1',
                'voiceGuessAutoSubmit' => ($settings['voice_guess_auto_submit'] ?? '1') === '1',
                'voiceGuessLang' => \App\Models\Setting::normalizeVoiceGuessLang((string) ($settings['voice_guess_lang'] ?? 'en-US')),
            ];
        @endphp
        const APP_ROOT = @json(rtrim(url('/'), '/') . '/');
        window.GAME_CONFIG = @json($gameConfigPayload);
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
                            red: '#ff8a80'
                        }
                    },
                    animation: {
                        'bounce-slow': 'bounce 3s infinite',
                    }
                }
            }
        }
    </script>
    <style>
        body { background-color: #fdfbf7; background-image: radial-gradient(#e5e7eb 1.3px, transparent 1.3px), radial-gradient(#e5e7eb 1.3px, transparent 1.3px); background-size: 24px 24px; background-position: 0 0, 12px 12px; color: #1e1e1e; overflow: hidden; overscroll-behavior: none; height: 100dvh; display: flex; flex-direction: column; font-feature-settings: 'ss01', 'cv01', 'cv11'; }
        :root { --nav-h: 3.5rem; --mobile-panel-h: 38dvh; --ink: #1e1e1e; }

        .neo-border { border: 3px solid var(--ink); box-shadow: 4px 4px 0px var(--ink); }
        .neo-btn { border: 2.5px solid var(--ink); box-shadow: 3px 3px 0px var(--ink); transition: transform 0.12s ease, box-shadow 0.12s ease, background-color 0.12s ease; }
        .neo-btn:hover { transform: translate(-1px, -1px); box-shadow: 4px 4px 0px var(--ink); }
        .neo-btn:active { transform: translate(2px, 2px); box-shadow: 0px 0px 0px var(--ink); }

        .chat-pattern { background-image: radial-gradient(rgba(30,30,30,0.05) 0.5px, transparent 0.5px); background-size: 12px 12px; background-color: #fcfcfc; }

        .tab-btn { transition: background-color 0.15s ease, color 0.15s ease, transform 0.12s ease; }
        .tab-btn.active { background-color: #ffeb3b; color: #1e1e1e; }
        .tab-btn.active .tab-icon { opacity: 1 !important; transform: scale(1.08); }
        .tab-btn.active .tab-label { opacity: 1; font-weight: 800; color: var(--ink); }

        .color-dot { transition: transform 0.15s ease, box-shadow 0.15s ease; border-width: 2px !important; }
        .color-dot:hover { transform: scale(1.12); z-index: 10; }
        .color-dot.active { transform: scale(1.1) !important; box-shadow: 0 0 0 2px #fff, 0 0 0 4px var(--ink) !important; z-index: 20; }

        .tool-btn { border: 2px solid transparent; transition: transform 0.12s ease, background-color 0.12s ease, border-color 0.12s ease; }
        .tool-btn.active-tool { background-color: #ffeb3b; border-color: #1e1e1e; box-shadow: 2px 2px 0px #1e1e1e; }

        #drawing-tools { container-type: inline-size; }
        .tools-layout {
            display: flex;
            flex-direction: column;
            gap: 0.45rem;
        }
        .tools-palette-row {
            display: flex;
            align-items: center;
            gap: 0.35rem;
            min-width: 0;
        }
        .tools-palette-scroll {
            display: flex;
            align-items: center;
            gap: 0.4rem;
            overflow-x: auto;
            padding: 0.25rem 0.2rem;
            scroll-behavior: smooth;
        }
        .tools-controls-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.45rem;
            flex-wrap: wrap;
        }
        .tool-btn-label { display: none; }
        .brush-presets { display: none; }
        .palette-scroll-btn { display: inline-flex; }

        @container (min-width: 520px) {
            .tools-palette-scroll {
                flex-wrap: wrap;
                overflow-x: visible;
                justify-content: center;
            }
            .palette-scroll-btn { display: none; }
            .brush-presets { display: flex; }
        }
        @container (min-width: 720px) {
            .tool-btn-label { display: inline; }
        }
        @container (min-width: 920px) {
            .tools-layout {
                flex-direction: row;
                align-items: center;
                justify-content: space-between;
                gap: 0.75rem;
            }
            .tools-palette-scroll {
                justify-content: flex-start;
            }
            .tools-controls-row {
                flex-wrap: nowrap;
                justify-content: flex-end;
                flex-shrink: 0;
            }
        }

        .brush-preset-btn.active-preset {
            background-color: var(--theme-yellow, #ffeb3b);
            border-color: var(--ink, #1e1e1e);
            box-shadow: 1.5px 1.5px 0px var(--ink, #1e1e1e);
        }
        .brush-range {
            -webkit-appearance: none;
            appearance: none;
            height: 6px;
            border-radius: 9999px;
            background: #e2e8f0;
            border: 1px solid rgba(30, 30, 30, 0.22);
        }
        .brush-range::-webkit-slider-thumb {
            -webkit-appearance: none;
            appearance: none;
            width: 16px;
            height: 16px;
            border-radius: 9999px;
            background: var(--theme-yellow, #ffeb3b);
            border: 2px solid var(--ink, #1e1e1e);
            box-shadow: 1.5px 1.5px 0px var(--ink, #1e1e1e);
            cursor: pointer;
            transition: transform 0.1s ease;
        }
        .brush-range::-webkit-slider-thumb:hover { transform: scale(1.12); }
        .brush-range::-moz-range-thumb {
            width: 16px;
            height: 16px;
            border-radius: 9999px;
            background: var(--theme-yellow, #ffeb3b);
            border: 2px solid var(--ink, #1e1e1e);
            box-shadow: 1.5px 1.5px 0px var(--ink, #1e1e1e);
            cursor: pointer;
        }

        .no-scrollbar::-webkit-scrollbar { display: none; }
        .tabular-nums { font-variant-numeric: tabular-nums; }
        .glass-header { background: rgba(255, 255, 255, 0.94); backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px); }

        #canvas-container { container-type: size; }
        .canvas-wrapper {
            width: min(100%, 100cqw, calc(100cqh * 4 / 3));
            height: min(100%, 100cqh, calc(100cqw * 3 / 4));
            transition: width 0.15s ease, height 0.15s ease;
        }
        #mobile-panel {
            height: var(--mobile-panel-h);
            transition: height 0.22s ease, border-color 0.22s ease;
        }
        #mobile-panel.mobile-panel-collapsed {
            height: 0px !important;
            border-top-width: 0px !important;
        }
        @media (max-width: 1023px) {
            body.mobile-kb-open header {
                padding-top: 0.25rem !important;
                padding-bottom: 0.25rem !important;
            }
            body.mobile-kb-open header > div {
                row-gap: 0.25rem !important;
            }
            body.mobile-kb-open #floating-word-hud > div {
                padding-top: 0.2rem !important;
                padding-bottom: 0.2rem !important;
            }
            body.mobile-kb-open #canvas-container {
                padding: 0.35rem !important;
            }
            body.mobile-kb-open #view-draw {
                min-height: 140px;
            }
            body.mobile-kb-open #mobile-panel {
                height: clamp(86px, 24dvh, 114px) !important;
                min-height: 84px;
            }
            body.mobile-kb-open #chat-box-mobile {
                padding: 0.35rem 0.6rem !important;
            }
            body.mobile-kb-open #mobile-chat-form-wrap {
                padding: 0.35rem 0.5rem !important;
            }
            body.mobile-kb-open #mobile-bottom-nav {
                display: none !important;
            }
            body.mobile-kb-open #kb-dismiss-btn {
                display: inline-flex !important;
            }
        }

        /* Results Screen Animations */
        .results-backdrop {
            background-color: #fdfbf7;
            background-image: radial-gradient(#e5e7eb 1.5px, transparent 1.5px), radial-gradient(#e5e7eb 1.5px, transparent 1.5px);
            background-size: 24px 24px;
            background-position: 0 0, 12px 12px;
        }
        .marker-highlight-results { position: relative; display: inline-block; z-index: 1; }
        .marker-highlight-results::before {
            content: '';
            position: absolute;
            bottom: 3px;
            left: -4px;
            right: -4px;
            height: 11px;
            background: #ffeb3b;
            z-index: -1;
            transform: rotate(-1.2deg);
            border-radius: 4px;
        }
        @keyframes resultsFadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        @keyframes resultsCardEnter {
            from { opacity: 0; transform: translateY(18px) scale(0.97); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }
        @keyframes podiumRise {
            from { opacity: 0; transform: translateY(36px) scaleY(0.86); }
            to { opacity: 1; transform: translateY(0) scaleY(1); }
        }
        @keyframes avatarPop {
            from { opacity: 0; transform: scale(0.55) translateY(14px); }
            to { opacity: 1; transform: scale(1) translateY(0); }
        }
        @keyframes crownDrop {
            0% { opacity: 0; transform: translateY(-22px) rotate(-14deg) scale(0.6); }
            70% { opacity: 1; transform: translateY(3px) rotate(5deg) scale(1.12); }
            100% { opacity: 1; transform: translateY(0) rotate(-4deg) scale(1); }
        }
        @keyframes rowSlideIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        #results-screen.results-active { animation: resultsFadeIn 220ms ease-out both; }
        #results-screen.results-active .results-card { animation: resultsCardEnter 380ms cubic-bezier(0.22, 1, 0.36, 1) 60ms both; }
        #results-screen.results-active .podium-tier-3 { animation: podiumRise 500ms cubic-bezier(0.34, 1.56, 0.64, 1) 160ms both; transform-origin: bottom; }
        #results-screen.results-active .podium-tier-2 { animation: podiumRise 520ms cubic-bezier(0.34, 1.56, 0.64, 1) 320ms both; transform-origin: bottom; }
        #results-screen.results-active .podium-tier-1 { animation: podiumRise 560ms cubic-bezier(0.34, 1.56, 0.64, 1) 480ms both; transform-origin: bottom; }
        #results-screen.results-active .podium-avatar-3 { animation: avatarPop 420ms cubic-bezier(0.34, 1.56, 0.64, 1) 280ms both; }
        #results-screen.results-active .podium-avatar-2 { animation: avatarPop 420ms cubic-bezier(0.34, 1.56, 0.64, 1) 440ms both; }
        #results-screen.results-active .podium-avatar-1 { animation: avatarPop 460ms cubic-bezier(0.34, 1.56, 0.64, 1) 600ms both; }
        #results-screen.results-active .crown-drop { animation: crownDrop 540ms cubic-bezier(0.34, 1.56, 0.64, 1) 780ms both; }
        #results-screen.results-active .standings-row { animation: rowSlideIn 320ms ease-out both; }

        @media (prefers-reduced-motion: reduce) {
            #results-screen.results-active,
            #results-screen.results-active .results-card,
            #results-screen.results-active .podium-tier-1,
            #results-screen.results-active .podium-tier-2,
            #results-screen.results-active .podium-tier-3,
            #results-screen.results-active .podium-avatar-1,
            #results-screen.results-active .podium-avatar-2,
            #results-screen.results-active .podium-avatar-3,
            #results-screen.results-active .crown-drop,
            #results-screen.results-active .standings-row {
                animation: none !important;
            }
        }
    </style>
    @include('partials.theme_styles')
</head>
<body class="fixed inset-0 w-full h-[100dvh] flex flex-col">
    <!-- Connection Lost Banner -->
    <div id="conn-lost-banner" class="fixed top-0 left-0 right-0 z-[200] bg-red-600 text-white py-2 px-4 flex items-center justify-center gap-2 transform -translate-y-full transition-transform duration-300 font-bold text-xs sm:text-sm">
        <x-icon name="alert-triangle" class="w-4 h-4 animate-pulse shrink-0" /> Connection Lost. Reconnecting...
    </div>

    <!-- Global Top-Layer Copy Feedback Banner (Always above header, canvas, and overlays) -->
    <div id="copy-feedback-banner" role="status" aria-live="polite"
        class="fixed top-3 left-1/2 -translate-x-1/2 z-[190] pointer-events-none opacity-0 -translate-y-3 transition-all duration-200">
        <div class="inline-flex items-center gap-2 bg-ink text-white border-2 border-ink px-3.5 py-1.5 rounded-full shadow-[3px_3px_0px_#ffeb3b] text-xs font-black tracking-wide whitespace-nowrap">
            <span class="inline-flex items-center justify-center w-4 h-4 rounded-full bg-pop-green text-ink shrink-0">
                <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
            </span>
            <span id="copy-feedback-text">Invite link copied!</span>
        </div>
    </div>

    <!-- Header / Top Bar -->
    <header class="glass-header border-b-[3px] border-ink shrink-0 z-[120] relative px-2.5 sm:px-5 lg:px-7 py-2">
        <div class="flex flex-wrap md:flex-nowrap items-center justify-between gap-x-3 gap-y-2 max-w-[1920px] mx-auto">
            <!-- Logo & Room Code -->
            <div class="order-1 flex items-center gap-2 sm:gap-3 shrink-0">
                @if($gameLogoSrc !== '')
                    <div class="hidden lg:flex items-center bg-pop-yellow px-2.5 py-1 border-[3px] border-ink shadow-[3px_3px_0px_#1e1e1e] select-none">
                        <img src="{{ $gameLogoSrc }}" alt="{{ $settings['site_name'] ?? 'Draw & Guess' }}" class="h-6 w-auto object-contain">
                    </div>
                @else
                    <h1 class="hidden lg:block font-black text-xl xl:text-2xl italic tracking-tighter transform -rotate-1 bg-pop-yellow px-3 py-1 border-[3px] border-ink shadow-[3px_3px_0px_#1e1e1e] select-none">
                        {{ $settings['cms_game_logo'] ?? 'DRAWGUESS' }}
                    </h1>
                @endif
                <div id="room-share-pill" class="inline-flex items-stretch bg-white border-[2.5px] border-ink rounded-xl shadow-[3px_3px_0px_#1e1e1e] overflow-hidden shrink-0">
                    <button type="button" id="copy-code-btn" onclick="copyRoomCode('code', event)" title="Copy room code" aria-label="Copy room code"
                        class="flex items-center gap-1.5 px-2.5 sm:px-3 py-1 sm:py-1.5 hover:bg-pop-yellow/70 active:bg-pop-green transition-colors cursor-pointer group">
                        <span class="hidden sm:inline text-[9px] font-black uppercase tracking-wider text-ink/50">Code</span>
                        <span id="room-code-display" class="font-mono font-black text-xs sm:text-base md:text-lg tracking-widest uppercase tabular-nums">{{ $room_code }}</span>
                        <span id="copy-code-icon" class="inline-flex items-center justify-center opacity-55 group-hover:opacity-100 transition-opacity shrink-0">
                            <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 01-2-2V4a2 2 0 012-2h9a2 2 0 012 2v1"/></svg>
                        </span>
                    </button>
                    <div class="w-[2px] bg-ink self-stretch"></div>
                    <button type="button" id="copy-link-btn" onclick="copyRoomCode('link', event)" title="Copy invite link" aria-label="Copy invite link"
                        class="flex items-center gap-1 px-2 sm:px-2.5 py-1 sm:py-1.5 bg-pop-blue/25 hover:bg-pop-blue active:bg-pop-green transition-colors cursor-pointer font-black text-[11px] sm:text-xs text-ink group">
                        <span id="copy-link-icon" class="inline-flex items-center justify-center shrink-0">
                            <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4" fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 13a5 5 0 007.54.54l3-3a5 5 0 00-7.07-7.07l-1.72 1.71"/><path stroke-linecap="round" stroke-linejoin="round" d="M14 11a5 5 0 00-7.54-.54l-3 3a5 5 0 007.07 7.07l1.71-1.71"/></svg>
                        </span>
                        <span id="copy-link-label" class="hidden sm:inline">Invite</span>
                    </button>
                </div>
            </div>

            <!-- Word/Status HUD (Own row on mobile, centered on md+) -->
            <div id="floating-word-hud" class="order-3 md:order-2 w-full md:w-auto md:flex-1 flex justify-center" style="display: none;">
                <div class="bg-pop-yellow/25 md:bg-white border-[2.5px] border-ink rounded-xl md:rounded-2xl px-3.5 sm:px-6 py-1 sm:py-2 shadow-[3px_3px_0px_#1e1e1e] max-w-full text-center">
                    <div class="flex items-center justify-center gap-2 sm:gap-3 overflow-hidden">
                        <div id="word-display" class="font-mono font-black text-sm sm:text-lg md:text-xl leading-none uppercase tracking-[0.18em] md:tracking-[0.28em] text-ink whitespace-nowrap truncate">WAITING</div>
                        <div id="word-len" class="bg-ink text-white font-mono text-[10px] sm:text-xs font-black px-1.5 py-0.5 rounded-md hidden tabular-nums shrink-0"></div>
                    </div>
                </div>
            </div>

            <!-- Round, Timer & Actions -->
            <div class="order-2 md:order-3 flex items-center gap-1.5 sm:gap-3 shrink-0">
                <!-- Round Pill (All viewports) -->
                <div class="flex items-center sm:flex-col sm:items-end justify-center leading-none bg-paper sm:bg-transparent border-2 sm:border-0 border-ink rounded-lg px-2 py-1 sm:p-0">
                    <span class="hidden sm:block text-[9px] font-black uppercase tracking-widest text-gray-500 mb-0.5">Round</span>
                    <div class="font-mono font-black text-xs sm:text-base md:text-xl tabular-nums">
                        <span class="sm:hidden text-ink/50 mr-0.5">R</span><span id="current-round">1</span><span class="text-gray-400 px-0.5">/</span><span id="max-rounds">3</span>
                    </div>
                </div>

                <!-- Timer Ring -->
                <div class="relative w-10 h-10 sm:w-12 sm:h-12 md:w-14 md:h-14 flex items-center justify-center bg-white border-[2.5px] sm:border-[3px] border-ink rounded-full shadow-[2px_2px_0px_#1e1e1e] sm:shadow-[3px_3px_0px_#1e1e1e] shrink-0">
                    <svg class="absolute inset-0 w-full h-full transform -rotate-90 p-1" viewBox="0 0 36 36">
                        <circle cx="18" cy="18" r="15.9155" fill="none" stroke="#f1f5f9" stroke-width="3" />
                        <path id="timer-progress" class="text-pop-pink transition-all duration-1000 ease-linear" stroke-dasharray="100, 100" d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" />
                    </svg>
                    <span id="timer" class="font-mono font-black text-xs sm:text-base md:text-lg pt-0.5 tabular-nums">--</span>
                </div>

                <!-- Header Actions -->
                <div class="flex gap-1.5 sm:gap-2">
                    <button type="button" id="voice-join-btn" onclick="window.voiceChat?.toggleJoin()" title="Join audio chat" aria-label="Join or leave audio chat"
                        class="{{ $gameConfigPayload['voiceScope'] === 'disabled' ? 'hidden ' : '' }}neo-btn px-2 sm:px-2.5 h-9 sm:h-11 rounded-xl bg-white hover:bg-pop-green flex items-center justify-center gap-1 text-xs font-black text-ink">
                        <span id="voice-join-icon" class="inline-flex items-center justify-center"><x-icon name="mic" class="w-4 h-4 shrink-0" /></span>
                        <span id="voice-join-label" class="hidden xl:inline">Voice</span>
                        <span id="voice-peer-count" class="hidden font-mono text-[10px] px-1 rounded bg-paper border border-ink tabular-nums">0</span>
                    </button>
                    <button type="button" id="voice-mute-btn" onclick="window.voiceChat?.toggleMute()" title="Mute or unmute microphone" aria-label="Mute or unmute microphone"
                        class="hidden neo-btn w-9 h-9 sm:w-11 sm:h-11 rounded-xl bg-pop-green hover:bg-green-300 flex items-center justify-center text-ink">
                        <span id="voice-mute-icon" class="inline-flex items-center justify-center"><x-icon name="mic" class="w-4 h-4 shrink-0" /></span>
                    </button>
                    <button type="button" id="host-skip-btn" onclick="skipTurnAction()" title="Host: Skip Current Turn" aria-label="Skip current turn"
                        class="hidden neo-btn px-2.5 h-9 sm:h-11 rounded-xl bg-pop-orange hover:bg-orange-300 flex items-center justify-center gap-1 text-xs font-black text-ink">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><polygon points="5 4 15 12 5 20 5 4"/><line x1="19" y1="5" x2="19" y2="19"/></svg>
                        <span class="hidden xl:inline">Skip</span>
                    </button>
                    <button type="button" onclick="toggleMusicUI()" title="Toggle sound & music" aria-label="Toggle sound and music"
                        class="neo-btn w-9 h-9 sm:w-11 sm:h-11 rounded-xl bg-white hover:bg-pop-yellow flex items-center justify-center text-ink">
                        <span id="music-icon" class="inline-flex items-center justify-center"><x-icon name="volume-on" class="w-4 h-4 sm:w-5 sm:h-5 shrink-0" /></span>
                    </button>
                    <button type="button" onclick="leaveRoom()" title="Leave room" aria-label="Leave room"
                        class="neo-btn w-9 h-9 sm:w-11 sm:h-11 rounded-xl bg-red-50 hover:bg-pop-red flex items-center justify-center text-ink">
                        <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4m7 14l5-5-5-5m5 5H9"/></svg>
                    </button>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Content Area -->
    <div class="flex-1 flex flex-col lg:flex-row overflow-hidden relative min-h-0">

        <!-- Sidebar Left: Players (Desktop) -->
        <aside id="view-rank-desktop" class="hidden lg:flex w-60 xl:w-68 bg-white border-r-[3px] border-ink flex-col z-10 min-h-0 shrink-0">
            <div class="px-4 py-3 bg-pop-blue border-b-[2.5px] border-ink font-black text-xs uppercase tracking-widest flex items-center justify-between">
                <span>Leaderboard</span>
                <span id="player-count-desktop" class="font-mono text-[11px] bg-white px-2 py-0.5 rounded border border-ink tabular-nums">0</span>
            </div>
            <div id="player-list" class="flex-1 overflow-y-auto p-3.5 space-y-2.5 bg-paper no-scrollbar"></div>
        </aside>

        <!-- Main Center: Canvas + Docked Toolbar -->
        <main id="view-draw" class="flex-1 flex flex-col bg-paper relative overflow-hidden min-h-0 min-w-0">

            <!-- Canvas Stage -->
            <div id="canvas-container" class="flex-1 min-h-0 w-full relative p-2 sm:p-4 lg:p-6 flex items-center justify-center bg-paper overflow-hidden">
                <div class="canvas-wrapper relative border-[2.5px] sm:border-[3px] border-ink shadow-[4px_4px_0px_#1e1e1e] sm:shadow-[6px_6px_0px_#1e1e1e] rounded-xl sm:rounded-2xl bg-white overflow-hidden isolate shrink-0">
                    <canvas id="game-canvas" class="w-full h-full block cursor-crosshair touch-none select-none"></canvas>
                    <canvas id="game-canvas-live" class="w-full h-full block absolute inset-0 pointer-events-none select-none z-10"></canvas>

                    <button type="button" id="canvas-download-btn" onclick="downloadCanvasPng()" title="Download canvas PNG" aria-label="Download canvas PNG"
                        class="hidden absolute top-2 right-2 z-30 w-8 h-8 rounded-lg border-2 border-ink bg-white/95 hover:bg-pop-green flex items-center justify-center shadow-[2px_2px_0px_#1e1e1e] transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4M7 10l5 5 5-5M12 15V3"/></svg>
                    </button>

                    <!-- Reactions (Positioned in bottom-right corner to keep center drawing area clear) -->
                    <div id="reaction-bar" class="hidden absolute bottom-2 right-2 sm:bottom-3 sm:right-3 flex gap-1.5 z-30 bg-white/90 backdrop-blur-sm border-2 border-ink rounded-2xl p-1 shadow-[3px_3px_0px_#1e1e1e]">
                        @foreach($reactionEmojis as $emoji)
                            <button type="button" data-emoji="{{ $emoji }}" onclick="sendReaction(this.dataset.emoji)"
                                class="w-8 h-8 sm:w-9 sm:h-9 hover:bg-pop-yellow rounded-xl active:scale-90 transition flex items-center justify-center text-lg sm:text-xl"
                                title="React {{ $emoji }}" aria-label="React {{ $emoji }}">{{ $emoji }}</button>
                        @endforeach
                    </div>

                    <div id="turn-notification" class="absolute inset-0 z-[60] flex items-center justify-center pointer-events-none opacity-0 transition-opacity duration-300">
                        <div class="px-6 py-3 sm:px-9 sm:py-4 rounded-2xl bg-pop-yellow border-[3px] border-ink font-black text-xl sm:text-3xl md:text-4xl shadow-[6px_6px_0px_#1e1e1e]">
                            YOUR TURN TO DRAW!
                        </div>
                    </div>

                    <div id="canvas-toasts" class="absolute top-2.5 left-2.5 right-2.5 z-40 pointer-events-none flex flex-col items-start gap-1.5"></div>
                </div>
            </div>

            <!-- Docked Drawing Toolbar (Container-responsive across phone, tablet & dual-sidebar desktop) -->
            @php
                $smallPreset = max($minBrush, min($maxBrush, (int) round($minBrush + ($maxBrush - $minBrush) * 0.08)));
                $medPreset = $defBrush;
                $largePreset = max($medPreset + 4, min($maxBrush, (int) round($minBrush + ($maxBrush - $minBrush) * 0.62)));
                $brushPresets = collect([$smallPreset, $medPreset, $largePreset])->unique()->sort()->values();
            @endphp
            <div id="drawing-tools" class="hidden shrink-0 bg-white border-t-[2.5px] border-ink px-2.5 py-2 sm:px-4 sm:py-2.5 z-40 shadow-[0_-2px_10px_rgba(0,0,0,0.04)]">
                <div class="max-w-6xl mx-auto tools-layout">
                    <!-- Color Palette Strip -->
                    <div class="tools-palette-row">
                        <button type="button" onclick="scrollPaletteStrip(-140)" class="palette-scroll-btn w-7 h-7 rounded-lg border-2 border-ink/25 bg-paper hover:border-ink items-center justify-center text-xs font-black shrink-0" aria-label="Scroll colors left">&lsaquo;</button>
                        <div id="palette-scroll-track" class="tools-palette-scroll no-scrollbar flex-1 min-w-0">
                            @foreach($paletteColors as $hex)
                                <button type="button" data-color="{{ $hex }}" style="background-color: {{ $hex }}"
                                    class="w-7 h-7 sm:w-[26px] sm:h-[26px] shrink-0 rounded-full border border-ink color-dot {{ strtolower($hex) === strtolower($defaultDrawColor) ? 'active' : '' }}"
                                    onclick="setColor('{{ $hex }}', this)" title="{{ $hex }}" aria-label="Color {{ $hex }}"></button>
                            @endforeach
                        </div>
                        <button type="button" onclick="scrollPaletteStrip(140)" class="palette-scroll-btn w-7 h-7 rounded-lg border-2 border-ink/25 bg-paper hover:border-ink items-center justify-center text-xs font-black shrink-0" aria-label="Scroll colors right">&rsaquo;</button>
                    </div>

                    <!-- Brush Size + Tools + Actions -->
                    <div class="tools-controls-row shrink-0">
                        <!-- Brush Size & Quick Presets -->
                        <div class="flex items-center gap-2 bg-paper border-2 border-ink/80 px-2.5 py-1 rounded-xl shadow-[2px_2px_0px_#1e1e1e] shrink-0">
                            <div class="w-6 h-6 rounded-lg bg-white border border-ink/30 flex items-center justify-center shrink-0">
                                <div id="brush-preview" class="rounded-full bg-ink border border-ink/40"></div>
                            </div>
                            <input type="range" min="{{ $minBrush }}" max="{{ $maxBrush }}" value="{{ $defBrush }}" id="brush-size" oninput="setSize(this.value)" class="brush-range w-20 sm:w-24 cursor-pointer" aria-label="Brush size">
                            <span id="brush-size-value" class="font-mono text-[11px] font-black min-w-[22px] text-center bg-white border border-ink/25 rounded px-1 py-0.5 tabular-nums">{{ $defBrush }}</span>

                            <div class="brush-presets items-center gap-1 pl-1 border-l border-ink/15">
                                @foreach($brushPresets as $bpIdx => $bpVal)
                                    @php $dotPx = 5 + ($bpIdx * 3); @endphp
                                    <button type="button" data-brush-preset="{{ $bpVal }}" onclick="setSize({{ $bpVal }})"
                                        class="brush-preset-btn w-6 h-6 rounded-md border border-transparent hover:border-ink/40 flex items-center justify-center {{ (int) $bpVal === (int) $defBrush ? 'active-preset' : '' }}"
                                        title="Brush size {{ $bpVal }}px" aria-label="Brush size {{ $bpVal }}">
                                        <span class="rounded-full bg-ink block" style="width: {{ $dotPx }}px; height: {{ $dotPx }}px;"></span>
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        <!-- Mode Selector & Canvas Actions -->
                        <div class="flex items-center gap-1.5 flex-1 sm:flex-initial justify-end min-w-0">
                            <div class="flex items-center gap-0.5 bg-paper border-2 border-ink/25 p-0.5 rounded-xl overflow-x-auto no-scrollbar max-w-full">
                                <button type="button" onclick="setTool('pen')" data-tool="pen" class="tool-btn active-tool px-2.5 py-1.5 rounded-lg text-xs font-bold flex items-center gap-1.5 shrink-0" title="Pen (B)">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 20h9M16.5 3.5a2.121 2.121 0 013 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                                    <span class="tool-btn-label">Pen</span>
                                </button>
                                @if(($settings['game_enable_eraser'] ?? '1') === '1')
                                    <button type="button" onclick="useEraser()" data-tool="eraser" class="tool-btn px-2.5 py-1.5 rounded-lg hover:bg-white text-xs font-bold flex items-center gap-1.5 shrink-0" title="Eraser (E)">
                                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 20H7L3 16c-.6-.6-.6-1.5 0-2.1l9.9-9.9c.6-.6 1.5-.6 2.1 0l5 5c.6.6.6 1.5 0 2.1L11 20M6 11l7 7"/></svg>
                                        <span class="tool-btn-label">Erase</span>
                                    </button>
                                @endif
                                @if(($settings['game_enable_fill'] ?? '1') === '1')
                                    <button type="button" onclick="setTool('fill')" data-tool="fill" class="tool-btn px-2.5 py-1.5 rounded-lg hover:bg-white text-xs font-bold flex items-center gap-1.5 shrink-0" title="Fill Bucket (G)">
                                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 11l-8-8-8.6 8.6a2 2 0 000 2.8l5.2 5.2c.8.8 2 .8 2.8 0L19 11zM5 2l5 5M2 13h15M22 20a2 2 0 01-4 0c0-1.6 1.7-2.4 2-4 .3 1.6 2 2.4 2 4z"/></svg>
                                        <span class="tool-btn-label">Fill</span>
                                    </button>
                                @endif
                                @if(($settings['game_enable_shapes'] ?? '1') === '1')
                                    <div class="w-px h-5 bg-ink/15 mx-0.5 shrink-0"></div>
                                    <button type="button" onclick="setTool('line')" data-tool="line" class="tool-btn px-2 py-1.5 rounded-lg hover:bg-white text-xs font-bold flex items-center justify-center shrink-0" title="Line (L)" aria-label="Line tool">
                                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24"><line x1="5" y1="19" x2="19" y2="5" stroke-linecap="round"/></svg>
                                    </button>
                                    <button type="button" onclick="setTool('rect')" data-tool="rect" class="tool-btn px-2 py-1.5 rounded-lg hover:bg-white text-xs font-bold flex items-center justify-center shrink-0" title="Rectangle (R)" aria-label="Rectangle tool">
                                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><rect x="4" y="5" width="16" height="14" rx="1.5"/></svg>
                                    </button>
                                    <button type="button" onclick="setTool('circle')" data-tool="circle" class="tool-btn px-2 py-1.5 rounded-lg hover:bg-white text-xs font-bold flex items-center justify-center shrink-0" title="Circle (C)" aria-label="Circle tool">
                                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="8"/></svg>
                                    </button>
                                @endif
                            </div>

                            <div class="flex items-center gap-1 shrink-0">
                                @if(($settings['game_enable_undo'] ?? '1') === '1')
                                    <button type="button" onclick="undoAction()" class="w-9 h-9 rounded-xl border-2 border-ink bg-white hover:bg-pop-blue/40 text-xs font-bold flex items-center justify-center shadow-[2px_2px_0px_#1e1e1e] active:translate-y-0.5 transition-colors" title="Undo last stroke (Ctrl+Z)" aria-label="Undo last stroke">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 14L4 9l5-5"/><path stroke-linecap="round" stroke-linejoin="round" d="M4 9h10.5a5.5 5.5 0 015.5 5.5v0a5.5 5.5 0 01-5.5 5.5H11"/></svg>
                                    </button>
                                @endif
                                @if(($settings['game_enable_clear'] ?? '1') === '1')
                                    <button type="button" onclick="clearCanvasAction()" class="w-9 h-9 rounded-xl border-2 border-ink bg-red-50 hover:bg-pop-red text-xs font-bold flex items-center justify-center shadow-[2px_2px_0px_#1e1e1e] active:translate-y-0.5 transition-colors" title="Clear canvas" aria-label="Clear canvas">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"/><path stroke-linecap="round" stroke-linejoin="round" d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6m5 0V4a1 1 0 011-1h2a1 1 0 011 1v2"/></svg>
                                    </button>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Phase Overlays (Covers full center workspace so choices never clip on phones) -->
            <div id="overlay" class="absolute inset-0 z-[100] hidden bg-paper/90 backdrop-blur-sm flex flex-col items-center justify-center p-3 sm:p-6 text-center overflow-y-auto">
                <div class="neo-border bg-white p-5 sm:p-8 md:p-10 rounded-2xl sm:rounded-3xl max-w-md w-full shadow-[6px_6px_0px_#1e1e1e] my-auto">
                    <h2 id="overlay-title" class="text-xl sm:text-3xl md:text-4xl font-black text-ink uppercase tracking-tight mb-1.5">IT'S YOUR TURN!</h2>
                    <p id="overlay-subtitle" class="text-xs sm:text-sm font-bold text-gray-500 mb-4 sm:mb-6">Ready to draw?</p>

                    <div id="word-selection" class="hidden flex-col gap-2 max-h-[38vh] overflow-y-auto no-scrollbar py-1"></div>
                    <button type="button" id="start-btn" onclick="startGame()" class="hidden neo-btn w-full py-3 sm:py-4 rounded-xl sm:rounded-2xl bg-pop-green hover:bg-green-300 text-sm sm:text-lg font-black uppercase tracking-wider">
                        Start Game
                    </button>
                    <div id="voice-lobby-hint" class="hidden mt-3 px-3 py-2 rounded-xl border-2 border-ink/25 bg-paper flex items-center justify-between gap-2 text-left text-xs font-bold text-ink/80">
                        <span class="flex items-center gap-1.5 min-w-0 truncate">
                            <x-icon name="mic" class="w-4 h-4 shrink-0" />
                            <span id="voice-lobby-hint-text" class="truncate">Room audio chat ready</span>
                        </span>
                        <button type="button" id="voice-lobby-hint-btn" onclick="window.voiceChat?.toggleJoin()" class="shrink-0 px-2.5 py-1 rounded-lg border-2 border-ink bg-white hover:bg-pop-green text-[11px] font-black uppercase">
                            Join Voice
                        </button>
                    </div>
                </div>
            </div>
        </main>

        <!-- Sidebar Right: Chat (Desktop) -->
        <aside id="view-chat" class="hidden lg:flex w-72 xl:w-80 bg-white border-l-[3px] border-ink flex-col min-h-0 shrink-0">
            <div class="px-4 py-3 bg-pop-pink border-b-[2.5px] border-ink font-black text-xs uppercase tracking-widest flex items-center justify-between gap-2">
                <span>Chat &amp; Guesses</span>
                <div class="flex items-center gap-1.5 shrink-0">
                    @php $initChatSfxMode = $gameConfigPayload['chatSfxMode']; @endphp
                    <button type="button" id="chat-sfx-btn-desktop" onclick="toggleChatSfxUI()"
                        title="Toggle chat message sound" aria-label="Toggle chat message sound"
                        class="{{ $initChatSfxMode === 'hidden' ? 'hidden' : 'inline-flex' }} items-center justify-center bg-white hover:bg-pop-yellow w-6 h-6 rounded border border-ink leading-none transition-colors">
                        <x-icon :name="$initChatSfxMode === 'disabled' ? 'bell-off' : 'bell'" class="w-3.5 h-3.5 shrink-0" />
                    </button>
                    <span id="chat-live-badge" class="inline-flex items-center gap-1 font-mono text-[10px] bg-white px-2 py-0.5 rounded border border-ink">
                        <span id="chat-live-dot" class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                        <span id="chat-live-label">Live</span>
                    </span>
                </div>
            </div>
            <div class="relative flex-1 min-h-0 flex flex-col overflow-hidden">
                <div id="chat-box" class="flex-1 overflow-y-auto p-3.5 space-y-2 flex flex-col-reverse chat-pattern no-scrollbar"></div>
                <button type="button" id="chat-scroll-btn-desktop" onclick="scrollChatToBottom('desktop')"
                    class="hidden absolute bottom-2.5 left-1/2 -translate-x-1/2 z-10 neo-btn bg-pop-yellow hover:bg-yellow-300 text-ink px-3 py-1 rounded-full text-[11px] font-black items-center gap-1 shadow-sm whitespace-nowrap">
                    <svg class="w-3 h-3 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6"><path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m0 0l-6-6m6 6l6-6"/></svg>
                    <span>New messages</span>
                </button>
            </div>
            <div class="p-3 border-t-[2.5px] border-ink bg-white">
                <div class="flex items-center justify-between gap-2 px-1 pb-1 min-h-[16px]" id="chat-meta-desktop">
                    <span id="chat-typing-desktop" class="text-[11px] font-bold text-gray-500 truncate"></span>
                    <span id="chat-char-count-desktop" class="hidden font-mono text-[10px] font-bold text-gray-500 tabular-nums shrink-0">0/255</span>
                </div>
                <form onsubmit="sendChat(event)" class="flex items-center gap-1.5">
                    <input type="text" id="chat-input" maxlength="255" class="flex-1 min-w-0 border-[2.5px] border-ink rounded-xl px-3 py-2.5 font-bold text-sm focus:outline-none focus:bg-paper" placeholder="Type guess or chat..." autocomplete="off">
                    <button type="button" id="voice-guess-btn-desktop" onclick="toggleVoiceGuess('desktop')"
                        title="Speak guess (Voice-to-Text)" aria-label="Speak guess with microphone" aria-pressed="false"
                        class="hidden neo-btn bg-white hover:bg-pop-yellow w-10 h-10 rounded-xl items-center justify-center text-ink shrink-0 transition-colors">
                        <x-icon name="mic" class="w-4 h-4 shrink-0" />
                    </button>
                    <button type="submit" id="chat-send-btn" class="neo-btn bg-pop-yellow hover:bg-yellow-300 px-3.5 py-2.5 rounded-xl font-black text-sm shrink-0">Send</button>
                </form>
            </div>
        </aside>

        <!-- Mobile Bottom Section (Collapsible Split) -->
        <div id="mobile-panel" class="lg:hidden bg-white border-t-[3px] border-ink flex flex-col overflow-hidden relative z-20 shrink-0">
            <div id="view-rank" class="hidden flex-1 p-3 overflow-hidden flex-col min-h-0">
                <div class="flex items-center justify-between border-b-2 border-ink pb-1.5 mb-2.5 shrink-0">
                    <h2 class="font-black text-sm uppercase tracking-wide">Leaderboard</h2>
                    <span id="player-count-mobile" class="font-mono text-[11px] font-bold bg-pop-blue/40 px-2 py-0.5 rounded border border-ink tabular-nums">0</span>
                </div>
                <div id="player-list-mobile" class="space-y-2 overflow-y-auto flex-1 no-scrollbar pb-1"></div>
            </div>
            <div id="view-chat-mobile" class="flex flex-1 flex-col overflow-hidden min-h-0">
                <div class="relative flex-1 min-h-0 flex flex-col overflow-hidden">
                    <div id="chat-box-mobile" class="flex-1 overflow-y-auto p-3 space-y-2 flex flex-col-reverse chat-pattern no-scrollbar"></div>
                    <button type="button" id="chat-scroll-btn-mobile" onclick="scrollChatToBottom('mobile')" onmousedown="event.preventDefault()"
                        class="hidden absolute bottom-2 left-1/2 -translate-x-1/2 z-10 neo-btn bg-pop-yellow hover:bg-yellow-300 text-ink px-2.5 py-1 rounded-full text-[10px] font-black items-center gap-1 shadow-sm whitespace-nowrap">
                        <svg class="w-3 h-3 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6"><path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m0 0l-6-6m6 6l6-6"/></svg>
                        <span>New messages</span>
                    </button>
                </div>
                <div id="mobile-chat-form-wrap" class="p-2.5 border-t-2 border-ink bg-white shrink-0">
                    <div id="chat-meta-mobile" class="hidden flex items-center justify-between gap-2 px-1 pb-1">
                        <span id="chat-typing-mobile" class="text-[10px] font-bold text-gray-500 truncate"></span>
                        <span id="chat-char-count-mobile" class="hidden font-mono text-[10px] font-bold text-gray-500 tabular-nums shrink-0">0/255</span>
                    </div>
                    <form onsubmit="sendChatMobile(event)" class="flex items-center gap-1.5 sm:gap-2">
                        <input type="text" id="chat-input-mobile" maxlength="255" enterkeyhint="send" class="flex-1 min-w-0 border-[2.5px] border-ink rounded-xl px-3 py-2 font-bold outline-none text-base leading-tight" placeholder="Type guess or chat..." autocomplete="off">
                        <button type="button" id="voice-guess-btn-mobile" onclick="toggleVoiceGuess('mobile')" onmousedown="event.preventDefault()"
                            title="Speak guess (Voice-to-Text)" aria-label="Speak guess with microphone" aria-pressed="false"
                            class="hidden neo-btn bg-white hover:bg-pop-yellow w-9 h-9 rounded-xl items-center justify-center text-ink shrink-0 transition-colors">
                            <x-icon name="mic" class="w-4 h-4 shrink-0" />
                        </button>
                        <button type="submit" id="chat-send-btn-mobile" onmousedown="event.preventDefault()" class="neo-btn bg-pop-pink px-3.5 py-2 rounded-xl font-black text-xs shrink-0">Send</button>
                        <button type="button" id="chat-sfx-btn-mobile" onclick="toggleChatSfxUI()" onmousedown="event.preventDefault()" title="Toggle chat message sound" aria-label="Toggle chat message sound" class="{{ $initChatSfxMode === 'hidden' ? 'hidden' : 'inline-flex' }} neo-btn bg-white hover:bg-pop-yellow w-9 h-9 rounded-xl font-black items-center justify-center shrink-0"><x-icon :name="$initChatSfxMode === 'disabled' ? 'bell-off' : 'bell'" class="w-4 h-4 shrink-0" /></button>
                        <button type="button" id="kb-dismiss-btn" onclick="dismissMobileKeyboard()" title="Hide keyboard" aria-label="Hide keyboard" class="hidden neo-btn bg-paper hover:bg-pop-yellow w-9 h-9 rounded-xl font-black text-sm items-center justify-center shrink-0">&darr;</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Mobile Bottom Nav -->
        <nav id="mobile-bottom-nav" class="lg:hidden h-[var(--nav-h)] bg-paper border-t-[3px] border-ink flex items-stretch gap-1.5 px-2 py-1.5 z-50 relative shrink-0">
            <button type="button" onclick="switchTab('rank')" id="tab-rank" class="tab-btn flex-1 flex items-center justify-center gap-1.5 rounded-xl border-2 border-ink/20 text-gray-600 font-bold">
                <svg class="tab-icon w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path stroke-linecap="round" stroke-linejoin="round" d="M23 21v-2a4 4 0 00-3-3.87m-4-12a4 4 0 010 7.75"/></svg>
                <span class="tab-label text-xs font-black">Players</span>
            </button>
            <button type="button" onclick="switchTab('draw')" id="tab-draw" class="tab-btn flex-1 flex items-center justify-center gap-1.5 rounded-xl border-2 border-ink/20 text-gray-600 font-bold">
                <svg class="tab-icon w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 8V4h4M20 8V4h-4M4 16v4h4m12-4v4h-4"/></svg>
                <span class="tab-label text-xs font-black">Focus</span>
            </button>
            <button type="button" onclick="switchTab('chat')" id="tab-chat" class="tab-btn active flex-1 flex items-center justify-center gap-1.5 rounded-xl border-2 border-ink font-bold relative">
                <svg class="tab-icon w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/></svg>
                <span class="tab-label text-xs font-black">Chat</span>
                <span id="chat-unread-badge" class="hidden min-w-[18px] h-[18px] px-1 rounded-full bg-pop-pink border border-ink font-mono text-[10px] font-black text-ink flex items-center justify-center tabular-nums">0</span>
            </button>
        </nav>
    </div>

    <!-- Game Over / Results Screen (Full-Viewport Responsive Overlay) -->
    <div id="results-screen" class="fixed inset-0 z-[150] hidden results-backdrop overflow-y-auto">
        <div class="min-h-full w-full flex flex-col items-center justify-center px-3 py-5 sm:px-6 sm:py-8">
            <div class="w-full max-w-2xl flex flex-col items-center">

                <!-- Header -->
                <div class="text-center mb-4 sm:mb-6">
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full border-[2.5px] border-ink bg-white shadow-[3px_3px_0px_#1e1e1e] text-[11px] font-black uppercase tracking-widest mb-2.5">
                        <span class="inline-flex items-center gap-1.5">
                            <x-icon name="trophy" class="w-3.5 h-3.5 shrink-0 text-amber-600" />
                            <span>Final Standings</span>
                        </span>
                        <span class="text-ink/30">&bull;</span>
                        <span id="results-round-meta" class="font-mono text-ink/70">3 Rounds</span>
                    </div>
                    <h2 id="results-winner-headline" class="text-2xl sm:text-4xl md:text-5xl font-black text-ink tracking-tight leading-tight px-2">
                        Match Complete
                    </h2>
                    <p id="results-subtitle" class="text-xs sm:text-sm font-bold text-ink/60 mt-1.5">
                        Every sketch and guess tallied.
                    </p>
                </div>

                <!-- Main Sketchbook Results Card -->
                <div class="results-card w-full bg-white border-[3.5px] border-ink rounded-2xl sm:rounded-3xl shadow-[8px_8px_0px_#1e1e1e] p-4 sm:p-7">

                    <!-- Podium Grid -->
                    <div id="podium" class="grid grid-cols-3 gap-2 sm:gap-4 items-end pt-6 sm:pt-8">

                        <!-- 2nd Place -->
                        <div id="winner-2-slot" class="podium-tier-2 flex flex-col items-center min-w-0">
                            <div class="podium-avatar-2 relative mb-2 sm:mb-3">
                                <div id="winner-2-avatar" class="w-12 h-12 sm:w-16 sm:h-16 md:w-[4.5rem] md:h-[4.5rem] rounded-2xl border-[3px] border-ink bg-slate-50 shadow-[3px_3px_0px_#1e1e1e] flex items-center justify-center text-2xl sm:text-4xl">—</div>
                                <span class="absolute -top-2 -right-2 w-6 h-6 rounded-full bg-slate-200 border-2 border-ink font-mono font-black text-[11px] flex items-center justify-center shadow-[1.5px_1.5px_0px_#1e1e1e]">2</span>
                            </div>
                            <div class="flex items-center justify-center gap-1 w-full mb-1.5 px-1">
                                <span id="winner-2-name" class="font-black text-xs sm:text-sm md:text-base text-ink truncate">---</span>
                                <span id="winner-2-you" class="hidden shrink-0 text-[9px] font-black bg-pop-blue text-ink border border-ink px-1.5 py-0.5 rounded-md">YOU</span>
                            </div>
                            <div class="w-full h-20 sm:h-28 md:h-32 bg-pop-blue/25 border-[3px] border-ink rounded-t-xl sm:rounded-t-2xl shadow-[4px_4px_0px_#1e1e1e] px-2 py-2.5 sm:py-3 flex flex-col items-center justify-between">
                                <div class="text-center leading-none">
                                    <div id="winner-2-score" class="font-mono font-black text-base sm:text-xl md:text-2xl text-ink tabular-nums">0</div>
                                    <div class="text-[9px] sm:text-[10px] font-black uppercase tracking-widest text-ink/50 mt-0.5">pts</div>
                                </div>
                                <div class="font-black text-2xl sm:text-3xl text-ink leading-none select-none">2</div>
                            </div>
                        </div>

                        <!-- 1st Place -->
                        <div id="winner-1-slot" class="podium-tier-1 flex flex-col items-center min-w-0 z-10">
                            <div class="podium-avatar-1 relative mb-2 sm:mb-3">
                                <span class="crown-drop absolute -top-5 sm:-top-7 left-1/2 -translate-x-1/2 select-none pointer-events-none">
                                    <x-icon name="crown-solid" class="w-7 h-7 sm:w-8 sm:h-8 drop-shadow-[1px_2px_0px_#1e1e1e]" />
                                </span>
                                <div id="winner-1-avatar" class="w-14 h-14 sm:w-20 sm:h-20 md:w-22 md:h-22 rounded-2xl border-[3.5px] border-ink bg-pop-yellow/35 shadow-[4px_4px_0px_#1e1e1e] flex items-center justify-center text-3xl sm:text-5xl">—</div>
                                <span class="absolute -bottom-1.5 -right-2 px-1.5 py-0.5 rounded-full bg-ink text-pop-yellow border-2 border-ink font-mono font-black text-[9px] sm:text-[10px] shadow-[1.5px_1.5px_0px_#ffeb3b]">1ST</span>
                            </div>
                            <div class="flex items-center justify-center gap-1 w-full mb-1.5 px-1">
                                <span id="winner-1-name" class="font-black text-xs sm:text-base md:text-lg text-ink truncate">---</span>
                                <span id="winner-1-you" class="hidden shrink-0 text-[9px] font-black bg-ink text-white px-1.5 py-0.5 rounded-md">YOU</span>
                            </div>
                            <div class="w-full h-28 sm:h-40 md:h-44 bg-pop-yellow border-[3.5px] border-ink rounded-t-xl sm:rounded-t-2xl shadow-[5px_5px_0px_#1e1e1e] px-2 py-3 sm:py-4 flex flex-col items-center justify-between">
                                <div class="text-center leading-none">
                                    <div id="winner-1-score" class="font-mono font-black text-lg sm:text-2xl md:text-3xl text-ink tabular-nums">0</div>
                                    <div class="text-[9px] sm:text-[10px] font-black uppercase tracking-widest text-ink/60 mt-0.5">pts</div>
                                </div>
                                <div class="font-black text-3xl sm:text-5xl text-ink leading-none select-none">1</div>
                            </div>
                        </div>

                        <!-- 3rd Place -->
                        <div id="winner-3-slot" class="podium-tier-3 flex flex-col items-center min-w-0">
                            <div class="podium-avatar-3 relative mb-2 sm:mb-3">
                                <div id="winner-3-avatar" class="w-11 h-11 sm:w-14 sm:h-14 md:w-16 md:h-16 rounded-2xl border-[3px] border-ink bg-orange-50 shadow-[3px_3px_0px_#1e1e1e] flex items-center justify-center text-xl sm:text-3xl">—</div>
                                <span class="absolute -top-2 -right-2 w-6 h-6 rounded-full bg-orange-200 border-2 border-ink font-mono font-black text-[11px] flex items-center justify-center shadow-[1.5px_1.5px_0px_#1e1e1e]">3</span>
                            </div>
                            <div class="flex items-center justify-center gap-1 w-full mb-1.5 px-1">
                                <span id="winner-3-name" class="font-black text-xs sm:text-sm text-ink truncate">---</span>
                                <span id="winner-3-you" class="hidden shrink-0 text-[9px] font-black bg-pop-pink text-ink border border-ink px-1.5 py-0.5 rounded-md">YOU</span>
                            </div>
                            <div class="w-full h-16 sm:h-22 md:h-24 bg-pop-pink/25 border-[3px] border-ink rounded-t-xl sm:rounded-t-2xl shadow-[3px_3px_0px_#1e1e1e] px-2 py-2 sm:py-2.5 flex flex-col items-center justify-between">
                                <div class="text-center leading-none">
                                    <div id="winner-3-score" class="font-mono font-black text-sm sm:text-lg md:text-xl text-ink tabular-nums">0</div>
                                    <div class="text-[9px] sm:text-[10px] font-black uppercase tracking-widest text-ink/50 mt-0.5">pts</div>
                                </div>
                                <div class="font-black text-xl sm:text-2xl text-ink leading-none select-none">3</div>
                            </div>
                        </div>

                    </div>

                    <!-- Match Summary Metrics -->
                    <div class="grid grid-cols-3 gap-2 sm:gap-3 mt-5 pt-4 border-t-2 border-dashed border-ink/15">
                        <div class="bg-[#fdfbf7] border-2 border-ink/15 rounded-xl px-2.5 py-2 text-center">
                            <div class="text-[10px] font-black uppercase tracking-wider text-ink/45">Players</div>
                            <div id="results-stat-players" class="font-mono font-black text-base sm:text-lg text-ink tabular-nums mt-0.5">0</div>
                        </div>
                        <div class="bg-[#fdfbf7] border-2 border-ink/15 rounded-xl px-2.5 py-2 text-center">
                            <div class="text-[10px] font-black uppercase tracking-wider text-ink/45">Top Score</div>
                            <div id="results-stat-top" class="font-mono font-black text-base sm:text-lg text-ink tabular-nums mt-0.5">0</div>
                        </div>
                        <div class="bg-[#fdfbf7] border-2 border-ink/15 rounded-xl px-2.5 py-2 text-center">
                            <div class="text-[10px] font-black uppercase tracking-wider text-ink/45">Your Rank</div>
                            <div id="results-stat-rank" class="font-mono font-black text-base sm:text-lg text-ink tabular-nums mt-0.5">—</div>
                        </div>
                    </div>

                    <!-- Remaining Players (4th+) -->
                    <div id="results-rest-wrap" class="hidden mt-4 pt-4 border-t-2 border-ink/10">
                        <div class="text-[10px] font-black uppercase tracking-widest text-ink/40 mb-2 text-left">Other Players</div>
                        <div id="results-rest-list" class="max-h-36 overflow-y-auto no-scrollbar space-y-2"></div>
                    </div>

                    <!-- Match Art Gallery -->
                    <div id="results-gallery-wrap" class="hidden mt-5 pt-4 border-t-2 border-dashed border-ink/15 text-left">
                        <div class="flex items-center justify-between mb-2.5">
                            <span class="text-[10px] font-black uppercase tracking-widest text-ink/50">Match Art Gallery</span>
                            <span id="results-gallery-count" class="font-mono text-[10px] font-bold bg-pop-purple/40 border border-ink px-2 py-0.5 rounded">0 sketches</span>
                        </div>
                        <div id="results-gallery-list" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3 max-h-64 overflow-y-auto no-scrollbar pr-0.5"></div>
                    </div>

                    <!-- Actions -->
                    <div class="mt-5 flex flex-col sm:flex-row gap-2.5 sm:gap-3 w-full">
                        <button id="results-play-again-btn" onclick="startGame()" class="hidden neo-btn flex-1 bg-pop-green hover:bg-green-300 px-5 py-3 sm:py-3.5 rounded-xl sm:rounded-2xl font-black uppercase tracking-wider text-sm sm:text-base text-ink">
                            <span class="inline-flex items-center justify-center gap-2">
                                <span>Play Again</span>
                                <x-icon name="refresh" class="w-4 h-4 shrink-0" />
                            </span>
                        </button>
                        <button id="results-return-btn" onclick="returnToLobby()" class="neo-btn flex-1 bg-white hover:bg-pop-yellow px-5 py-3 sm:py-3.5 rounded-xl sm:rounded-2xl font-black uppercase tracking-wider text-sm sm:text-base text-ink flex items-center justify-center gap-2">
                            <x-icon name="home" class="w-4 h-4 shrink-0" />
                            <span id="results-return-label">Return to Lobby</span>
                            <span id="results-return-countdown" class="font-mono text-xs sm:text-sm font-black px-2 py-0.5 rounded-lg bg-pop-yellow border-2 border-ink tabular-nums">{{ $gameConfigPayload['resultsCountdownSeconds'] }}s</span>
                        </button>
                    </div>
                    <p id="results-wait-note" class="hidden text-[11px] font-bold text-ink/50 text-center mt-2.5">
                        Returning everyone to the lobby automatically unless the host starts another match
                    </p>
                </div>

            </div>
        </div>
    </div>

    <!-- Scripts -->
    <div id="voice-audio-container" class="hidden" aria-hidden="true"></div>
    @include('partials.pwa_install_prompt')

    <script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.9.2/dist/confetti.browser.min.js"></script>
    <script src="{{ asset('js/dialog.js') }}?v={{ filemtime(public_path('js/dialog.js')) }}"></script>
    <script src="{{ asset('js/sounds.js') }}?v={{ filemtime(public_path('js/sounds.js')) }}"></script>
    <script src="{{ asset('js/voice.js') }}?v={{ filemtime(public_path('js/voice.js')) }}"></script>
    <script src="{{ asset('js/game.js') }}?v={{ filemtime(public_path('js/game.js')) }}"></script>
</body>
</html>
