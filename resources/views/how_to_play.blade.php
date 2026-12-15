<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>{{ $settings['cms_how_to_play_title'] ?? 'How to Play' }} — {{ $settings['site_name'] ?? 'Draw & Guess' }}</title>
    <meta name="description" content="{{ $settings['cms_meta_description'] ?? 'Learn how to play Draw & Guess.' }}">
    @include('partials.pwa_head')
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@400;500;600;700&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['Fredoka', 'sans-serif'], mono: ['JetBrains Mono', 'monospace'] },
                    colors: {
                        paper: '#fdfbf7', ink: '#1e1e1e',
                        pop: {
                            yellow: '#ffeb3b',
                            blue: '#4fc3f7',
                            pink: '#ff80ab',
                            purple: '#ce93d8',
                            green: '#b9f6ca',
                            orange: '#ffb74d',
                            red: '#ff8a80',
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
        }
        .fun-card { border: 3px solid #1e1e1e; box-shadow: 7px 7px 0px #1e1e1e; border-radius: 1.5rem; }
        .fun-card:not(.bg-ink):not([class*="bg-pop-"]) { background: white; }
        .fun-card-flat { background: white; border: 2.5px solid #1e1e1e; border-radius: 1.1rem; }
        .marker-highlight { position: relative; white-space: nowrap; font-weight: 900; z-index: 1; }
        .marker-highlight::before { content: ''; position: absolute; bottom: 4px; left: -3px; right: -3px; height: 10px; background: #ffeb3b; z-index: -1; transform: rotate(-1deg); border-radius: 3px; }
        .step-num { width: 38px; height: 38px; min-width: 38px; display: flex; align-items: center; justify-content: center; border-radius: 12px; font-weight: 900; font-size: 1.05rem; border: 2.5px solid #1e1e1e; box-shadow: 3px 3px 0 #1e1e1e; transform: rotate(-4deg); }
        .btn-back { border: 2.5px solid #1e1e1e; box-shadow: 4px 4px 0px #1e1e1e; transition: transform 0.12s ease, box-shadow 0.12s ease; }
        .btn-back:active { transform: translate(2px, 2px); box-shadow: 1px 1px 0px #1e1e1e; }
        .tool-chip { display: inline-flex; align-items: center; gap: 6px; background: #fdfbf7; border: 2px solid #1e1e1e; border-radius: 8px; padding: 3px 9px; font-weight: 700; font-size: 0.78rem; box-shadow: 2px 2px 0 #1e1e1e; }
        .score-row { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: 10px 0; border-bottom: 1.5px dashed #e5e7eb; }
        .score-row:last-child { border-bottom: none; }
        .badge { display: inline-flex; align-items: center; gap: 4px; border: 2px solid #1e1e1e; border-radius: 9999px; padding: 3px 10px; font-weight: 800; font-size: 0.75rem; }
        .faq-item summary { cursor: pointer; list-style: none; display: flex; align-items: center; justify-content: space-between; gap: 1rem; }
        .faq-item summary::-webkit-details-marker { display: none; }
        .faq-item[open] summary::after { transform: rotate(180deg); }
        .faq-item summary::after { content: '▾'; transition: transform 0.2s; font-size: 1.15rem; }
    </style>
    @include('partials.theme_styles')
</head>
<body class="min-h-screen p-4 sm:p-8 flex flex-col items-center pb-14">
    @php
        $stepColors = ['bg-pop-blue', 'bg-pop-yellow', 'bg-pop-pink', 'bg-pop-green', 'bg-pop-orange', 'bg-pop-purple'];
        $minPts = (int) ($settings['guess_min_score'] ?? 5);
        $maxBasePts = (int) ($settings['guess_base_score'] ?? 40);
        $b1 = (int) ($settings['first_guess_bonus'] ?? 10);
        $b2 = (int) ($settings['second_guess_bonus'] ?? 5);
        $b3 = (int) ($settings['third_guess_bonus'] ?? 2);
        $hintPen = (int) ($settings['hint_penalty'] ?? 5);
        $drawerPts = (int) ($settings['drawer_bonus_per_guess'] ?? 15);
        $minPlayers = (int) ($settings['min_players_to_start'] ?? 2);
        $maxPlayersLimit = (int) ($settings['max_players_limit'] ?? 10);
    @endphp

    <div class="w-full max-w-3xl space-y-7">
        <!-- Header -->
        <div class="flex items-center justify-between pt-1">
            <a href="{{ route('lobby') }}" class="btn-back px-4 py-2 bg-pop-blue rounded-xl font-black text-xs sm:text-sm uppercase tracking-wider">
                &larr; Back to Lobby
            </a>
            <div class="badge bg-pop-orange">RULEBOOK</div>
        </div>

        <!-- Hero -->
        <div class="text-center space-y-2.5 py-2">
            <div class="w-14 h-14 sm:w-16 sm:h-16 mx-auto rounded-2xl bg-pop-yellow border-[3px] border-ink shadow-[4px_4px_0_#1e1e1e] flex items-center justify-center text-ink">
                <x-icon name="palette" class="w-7 h-7 sm:w-8 sm:h-8" />
            </div>
            <h1 class="text-4xl sm:text-5xl font-black tracking-tight leading-none">
                <span class="marker-highlight">{{ $settings['cms_how_to_play_title'] ?? 'How to Play' }}</span>
            </h1>
            <p class="text-ink/60 font-bold text-xs sm:text-sm max-w-md mx-auto">
                {{ $settings['cms_how_to_play_subtitle'] ?? 'Everything you need to draw, guess, and dominate the leaderboard' }}
            </p>
        </div>

        <!-- Quick Overview -->
        <div class="fun-card p-5 sm:p-6 bg-pop-yellow/25">
            <h2 class="text-lg sm:text-xl font-black uppercase tracking-tight mb-2 flex items-center gap-2">
                <x-icon name="target" class="w-5 h-5 shrink-0" />
                <span>Quick Overview</span>
            </h2>
            <p class="text-gray-800 font-semibold leading-relaxed text-sm sm:text-base">
                {{ $settings['cms_how_to_play_overview'] ?? '' }}
            </p>
            <div class="mt-3 flex flex-wrap gap-2">
                <span class="tool-chip font-mono">{{ $minPlayers }}–{{ $maxPlayersLimit }} Players / Room</span>
                <span class="tool-chip font-mono">Non-Repeating Words</span>
                <span class="tool-chip font-mono">4:3 Synced Canvas</span>
            </div>
        </div>

        <!-- Dynamic CMS Steps -->
        @if(!empty($steps))
            <div>
                <h2 class="text-xl sm:text-2xl font-black uppercase tracking-tight mb-4 flex items-center gap-2">
                    <x-icon name="clipboard-list" class="w-5 h-5 shrink-0" />
                    <span>Step-by-Step Game Flow</span>
                </h2>
                <div class="space-y-4">
                    @foreach($steps as $idx => $step)
                        @php
                            $bg = $stepColors[$idx % count($stepColors)];
                            $chips = array_filter(array_map('trim', explode(',', (string) ($step['chips'] ?? ''))));
                        @endphp
                        <div class="fun-card p-5 flex gap-4 sm:gap-5 items-start">
                            <div class="step-num shrink-0 {{ $bg }}">{{ $idx + 1 }}</div>
                            <div class="space-y-1.5 flex-1 min-w-0">
                                <h3 class="text-base sm:text-lg font-black tracking-tight">{{ $step['title'] ?? '' }}</h3>
                                <p class="text-gray-700 font-medium leading-relaxed text-sm sm:text-base">{{ $step['body'] ?? '' }}</p>
                                @if(!empty($chips))
                                    <div class="flex flex-wrap gap-1.5 pt-1">
                                        @foreach($chips as $chip)
                                            <span class="tool-chip">{{ $chip }}</span>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- Live Synced Scoring System -->
        <div class="fun-card p-5 sm:p-6">
            <h2 class="text-xl sm:text-2xl font-black uppercase tracking-tight mb-3 flex items-center gap-2">
                <x-icon name="star" class="w-5 h-5 shrink-0" />
                <span>Live Scoring Rules</span>
            </h2>
            <div>
                <div class="score-row">
                    <div class="flex items-center gap-3">
                        <span class="w-9 h-9 rounded-xl bg-pop-blue/25 border-2 border-ink flex items-center justify-center shrink-0">
                            <x-icon name="bolt" class="w-4 h-4" />
                        </span>
                        <div>
                            <div class="font-black text-sm sm:text-base">Base Speed Score</div>
                            <div class="text-xs text-gray-500 font-bold">Scales with remaining time (-{{ $hintPen }} pts per revealed hint)</div>
                        </div>
                    </div>
                    <div class="badge bg-pop-blue font-mono shrink-0">{{ $minPts }}–{{ $maxBasePts }} pts</div>
                </div>
                <div class="score-row">
                    <div class="flex items-center gap-3">
                        <span class="w-9 h-9 rounded-xl bg-pop-yellow border-2 border-ink flex items-center justify-center shrink-0">
                            <x-icon name="trophy" class="w-4 h-4" />
                        </span>
                        <div>
                            <div class="font-black text-sm sm:text-base">First Correct Guess Bonus</div>
                            <div class="text-xs text-gray-500 font-bold">Extra speed podium bonus for 1st correct player</div>
                        </div>
                    </div>
                    <div class="badge bg-pop-yellow font-mono shrink-0">+{{ $b1 }} pts</div>
                </div>
                <div class="score-row">
                    <div class="flex items-center gap-3">
                        <span class="w-9 h-9 rounded-xl bg-gray-100 border-2 border-ink flex items-center justify-center shrink-0">
                            <x-icon name="award" class="w-4 h-4" />
                        </span>
                        <div>
                            <div class="font-black text-sm sm:text-base">2nd &amp; 3rd Guess Bonus</div>
                            <div class="text-xs text-gray-500 font-bold">Fast follow-up podium bonuses</div>
                        </div>
                    </div>
                    <div class="badge bg-gray-100 font-mono shrink-0">+{{ $b2 }} / +{{ $b3 }} pts</div>
                </div>
                <div class="score-row">
                    <div class="flex items-center gap-3">
                        <span class="w-9 h-9 rounded-xl bg-pop-pink/35 border-2 border-ink flex items-center justify-center shrink-0">
                            <x-icon name="palette" class="w-4 h-4" />
                        </span>
                        <div>
                            <div class="font-black text-sm sm:text-base">Drawer Bonus</div>
                            <div class="text-xs text-gray-500 font-bold">Awarded per guesser who solves your drawing</div>
                        </div>
                    </div>
                    <div class="badge bg-pop-pink font-mono shrink-0">+{{ $drawerPts }} pts each</div>
                </div>
            </div>
        </div>

        <!-- Pro Tips -->
        @if(!empty($tips))
            <div class="fun-card p-5 sm:p-6 bg-ink text-white">
                <h2 class="text-xl sm:text-2xl font-black uppercase tracking-tight mb-4 text-pop-yellow flex items-center gap-2">
                    <x-icon name="sparkles" class="w-5 h-5 shrink-0" />
                    <span>Pro Tips</span>
                </h2>
                <ul class="space-y-3 text-sm sm:text-base">
                    @foreach($tips as $tip)
                        <li class="flex items-start gap-3">
                            <span class="text-pop-yellow shrink-0 mt-0.5">&rarr;</span>
                            <span class="font-medium text-gray-300">
                                <strong class="text-white font-bold">{{ $tip['title'] ?? '' }}</strong>
                                {{ $tip['body'] ?? '' }}
                            </span>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Dynamic FAQ -->
        @if(!empty($faqs))
            <div class="fun-card p-5 sm:p-6">
                <h2 class="text-xl sm:text-2xl font-black uppercase tracking-tight mb-4 flex items-center gap-2">
                    <x-icon name="help-circle" class="w-5 h-5 shrink-0" />
                    <span>FAQ</span>
                </h2>
                <div class="space-y-3">
                    @foreach($faqs as $faq)
                        <details class="faq-item fun-card-flat p-4">
                            <summary class="font-black text-sm sm:text-base">{{ $faq['question'] ?? '' }}</summary>
                            <p class="mt-2.5 text-gray-700 font-medium text-sm leading-relaxed">{{ $faq['answer'] ?? '' }}</p>
                        </details>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- CTA -->
        <div class="text-center space-y-4 py-3">
            <h2 class="text-2xl sm:text-3xl font-black">{{ $settings['cms_how_to_play_cta_title'] ?? 'Ready to Play?' }}</h2>
            <a href="{{ route('lobby') }}" class="inline-flex items-center justify-center gap-2 px-8 py-3.5 bg-pop-yellow border-[3px] border-ink rounded-2xl font-black text-base sm:text-lg uppercase tracking-wider shadow-[5px_5px_0_#1e1e1e] hover:shadow-[7px_7px_0_#1e1e1e] transition-all">
                <span>{{ $settings['cms_how_to_play_cta_btn'] ?? "Let's Draw!" }}</span>
                <x-icon name="palette" class="w-5 h-5 shrink-0" />
            </a>
        </div>

        @if(($footer_pages ?? collect())->isNotEmpty())
            <footer class="flex flex-wrap items-center justify-center gap-x-4 gap-y-1.5 text-xs font-bold text-ink/65">
                @foreach($footer_pages as $fp)
                    <a href="{{ route('page.show', $fp->slug) }}" class="hover:text-ink hover:underline">{{ $fp->title }}</a>
                    @if(! $loop->last)<span>&bull;</span>@endif
                @endforeach
            </footer>
        @endif
    </div>
</body>
</html>
