<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>{{ $page->title }} — {{ $settings['site_name'] ?? 'Draw & Guess' }}</title>
    @include('partials.pwa_head')
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@400;500;600;700&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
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
        .fun-card { background: #ffffff; border: 3px solid #1e1e1e; box-shadow: 8px 8px 0px #1e1e1e; border-radius: 1.5rem; }
        .btn-back { border: 2.5px solid #1e1e1e; box-shadow: 4px 4px 0px #1e1e1e; transition: transform 0.12s ease, box-shadow 0.12s ease; }
        .btn-back:active { transform: translate(2px, 2px); box-shadow: 1px 1px 0px #1e1e1e; }
    </style>
    @include('partials.theme_styles')
</head>
<body class="min-h-screen p-4 sm:p-8 flex flex-col items-center">
    <div class="w-full max-w-3xl space-y-6 my-auto py-4">
        <div class="flex items-center justify-between gap-3">
            <a href="{{ route('lobby') }}" class="btn-back px-4 py-2 bg-pop-blue rounded-xl font-black text-xs sm:text-sm uppercase tracking-wider">
                &larr; Back to Lobby
            </a>
            @if($page->badge)
                <span class="font-mono text-xs font-bold uppercase px-3 py-1 rounded-full bg-pop-yellow border-2 border-ink shadow-[2px_2px_0px_#1e1e1e]">
                    {{ $page->badge }}
                </span>
            @endif
        </div>

        <article class="fun-card p-6 sm:p-10">
            <header class="border-b-2 border-ink/15 pb-5 mb-6">
                <h1 class="text-3xl sm:text-4xl font-black tracking-tight text-ink">{{ $page->title }}</h1>
                @if($page->summary)
                    <p class="text-sm sm:text-base font-semibold text-ink/60 mt-2">{{ $page->summary }}</p>
                @endif
            </header>

            <div class="text-sm sm:text-base">
                {!! $page->renderedHtml() !!}
            </div>
        </article>

        @if($footer_pages->isNotEmpty())
            <footer class="flex flex-wrap items-center justify-center gap-x-4 gap-y-1.5 text-xs font-bold text-ink/65 pt-2">
                <a href="{{ route('lobby') }}" class="hover:text-ink hover:underline">Lobby</a>
                @foreach($footer_pages as $fp)
                    <span>&bull;</span>
                    <a href="{{ route('page.show', $fp->slug) }}" class="hover:text-ink hover:underline">{{ $fp->title }}</a>
                @endforeach
            </footer>
        @endif
    </div>
</body>
</html>
