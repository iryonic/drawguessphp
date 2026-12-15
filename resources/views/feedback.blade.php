<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $settings['cms_feedback_title'] ?? 'Feedback' }} - {{ $settings['site_name'] ?? 'Draw & Guess' }}</title>
    @include('partials.pwa_head')
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['Fredoka', 'sans-serif'] },
                    colors: {
                        paper: '#fdfbf7',
                        ink: '#1e1e1e',
                        pop: {
                            yellow: '#ffeb3b',
                            blue: '#4fc3f7',
                            pink: '#ff80ab',
                            green: '#b9f6ca',
                            red: '#ff8a80',
                        }
                    }
                }
            }
        }
    </script>
    <style>
        body {
            font-family: 'Fredoka', sans-serif;
            background-color: #fdfbf7;
            background-image: radial-gradient(#e5e7eb 1.4px, transparent 1.4px), radial-gradient(#e5e7eb 1.4px, transparent 1.4px);
            background-size: 24px 24px;
            background-position: 0 0, 12px 12px;
            color: #1e1e1e;
        }
        .neo-border { border: 3px solid #1e1e1e; box-shadow: 7px 7px 0px #1e1e1e; }
        .neo-btn { border: 2.5px solid #1e1e1e; box-shadow: 4px 4px 0px #1e1e1e; transition: transform 0.12s ease, box-shadow 0.12s ease; }
        .neo-btn:hover { transform: translate(-1px, -1px); box-shadow: 5px 5px 0px #1e1e1e; }
        .neo-btn:active { transform: translate(2px, 2px); box-shadow: 1px 1px 0px #1e1e1e; }
        .rating-star {
            width: 44px;
            height: 44px;
            border: 2px solid #e5e7eb;
            border-radius: 0.75rem;
            background: #ffffff;
            color: #9ca3af;
            font-size: 1.5rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: transform 0.12s ease, background-color 0.12s ease, border-color 0.12s ease, color 0.12s ease;
        }
        .rating-star:hover { transform: translateY(-2px); border-color: #1e1e1e; color: #1e1e1e; }
        .rating-star.active { background: #ffeb3b; border-color: #1e1e1e; color: #1e1e1e; box-shadow: 2px 2px 0px #1e1e1e; }
    </style>
    @include('partials.theme_styles')
</head>
<body class="min-h-[100dvh] flex items-center justify-center p-4 sm:p-6">

    <div class="max-w-md w-full bg-white neo-border p-6 sm:p-8 rounded-3xl">
        <div class="text-center mb-6">
            <a href="{{ route('lobby') }}" class="inline-flex items-center gap-1.5 mb-4 px-3 py-1 rounded-lg border-2 border-ink bg-paper hover:bg-pop-blue text-xs font-black uppercase tracking-wider transition-colors">
                &larr; Back to Lobby
            </a>
            <h1 class="text-3xl sm:text-4xl font-black text-ink tracking-tight">{{ $settings['cms_feedback_title'] ?? 'FEEDBACK' }}</h1>
            <p class="text-ink/60 font-semibold text-sm mt-1 inline-flex items-center justify-center gap-1.5">
                <span>{{ $settings['cms_feedback_subtitle'] ?? 'Help us make DrawGuess even better!' }}</span>
                <x-icon name="pencil" class="w-3.5 h-3.5 shrink-0 text-ink/70" />
            </p>
        </div>

        <form id="feedback-form" class="space-y-5">
            <div>
                <label for="username" class="block text-xs font-black uppercase tracking-wider text-ink/70 mb-1.5">Your Name</label>
                <input type="text" id="username" maxlength="50"
                    class="w-full bg-paper border-[2.5px] border-ink rounded-xl px-4 py-2.5 font-bold text-sm focus:bg-white focus:outline-none focus:shadow-[3px_3px_0px_#1e1e1e] transition-shadow"
                    placeholder="Enter your name...">
            </div>

            <div>
                <span class="block text-xs font-black uppercase tracking-wider text-ink/70 mb-2 text-center">Your Rating</span>
                <div class="flex justify-center gap-2" id="star-container">
                    @for($i = 1; $i <= 5; $i++)
                        <button type="button" class="rating-star" data-value="{{ $i }}" aria-label="Rate {{ $i }} stars">
                            <x-icon name="star-solid" class="w-5 h-5" />
                        </button>
                    @endfor
                </div>
                <input type="hidden" id="rating" value="0">
            </div>

            <div>
                <label for="message" class="block text-xs font-black uppercase tracking-wider text-ink/70 mb-1.5">Message</label>
                <textarea id="message" rows="4" maxlength="2000"
                    class="w-full bg-paper border-[2.5px] border-ink rounded-xl px-4 py-3 font-semibold text-sm focus:bg-white focus:outline-none focus:shadow-[3px_3px_0px_#1e1e1e] transition-shadow resize-none"
                    placeholder="{{ $settings['cms_feedback_placeholder'] ?? "What's on your mind? Suggestions, bugs, or love..." }}"></textarea>
            </div>

            <button type="submit" class="w-full neo-btn py-3.5 bg-pop-yellow hover:bg-yellow-300 text-ink font-black text-base uppercase tracking-wider rounded-2xl flex items-center justify-center gap-2">
                <span>{{ $settings['cms_feedback_button'] ?? 'Send Feedback' }}</span>
                <x-icon name="rocket" class="w-4 h-4 shrink-0" />
            </button>
        </form>

        <div id="success-msg" class="hidden text-center py-8">
            <div class="w-16 h-16 mx-auto mb-4 rounded-2xl bg-pop-green border-[3px] border-ink shadow-[4px_4px_0px_#1e1e1e] flex items-center justify-center text-ink">
                <x-icon name="check-circle" class="w-8 h-8" />
            </div>
            <h2 class="text-2xl sm:text-3xl font-black text-ink mb-2">{{ $settings['cms_feedback_success_title'] ?? 'THANK YOU!' }}</h2>
            <p class="text-ink/70 font-semibold text-sm mb-6">{{ $settings['cms_feedback_success_message'] ?? 'Your feedback has been beamed to our servers!' }}</p>
            <a href="{{ route('home') }}" class="inline-block neo-btn px-7 py-3 bg-pop-green text-ink font-black rounded-xl text-sm uppercase tracking-wider">Back to Game</a>
        </div>
    </div>

    <script>
        const APP_ROOT = @json(rtrim(url('/'), '/') . '/');
    </script>
    <script src="{{ asset('js/dialog.js') }}?v={{ filemtime(public_path('js/dialog.js')) }}"></script>
    <script src="{{ asset('js/sounds.js') }}?v={{ filemtime(public_path('js/sounds.js')) }}"></script>
    <script>
        const stars = document.querySelectorAll('.rating-star');
        const ratingInput = document.getElementById('rating');
        const form = document.getElementById('feedback-form');
        const successMsg = document.getElementById('success-msg');
        const usernameInput = document.getElementById('username');

        const savedPlayer = JSON.parse(sessionStorage.getItem('dg_player') || localStorage.getItem('dg_player') || '{}');
        if (usernameInput && savedPlayer && savedPlayer.username) {
            usernameInput.value = savedPlayer.username;
        }

        stars.forEach(star => {
            star.onclick = () => {
                try { sfx.play('pop'); } catch (e) { }
                const val = parseInt(star.dataset.value, 10);
                ratingInput.value = val;
                stars.forEach((s, i) => {
                    s.classList.toggle('active', i < val);
                });
            };
        });

        form.onsubmit = async (e) => {
            e.preventDefault();

            const rating = parseInt(ratingInput.value, 10);
            if (rating === 0) {
                await dgAlert('Please select a star rating before sending!', { title: 'Rating Required', icon: 'star' });
                return;
            }

            const btn = form.querySelector('button[type="submit"]');
            btn.disabled = true;
            const origLabel = btn.innerHTML;
            btn.textContent = 'SENDING...';

            const data = new URLSearchParams({
                token: savedPlayer.token || '',
                username: usernameInput.value,
                message: document.getElementById('message').value,
                rating: ratingInput.value
            });

            try {
                const res = await fetch(@json(url('/api/feedback')), {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: data
                }).then(r => r.json());

                if (res.success) {
                    try { sfx.play('success'); } catch (e) { }
                    form.classList.add('hidden');
                    successMsg.classList.remove('hidden');
                } else {
                    await dgAlert(res.error || 'Something went wrong while sending feedback.', { title: 'Submission Error', icon: 'warn' });
                    btn.disabled = false;
                    btn.innerHTML = origLabel;
                }
            } catch (err) {
                await dgAlert('Network error. Please check your connection and try again.', { title: 'Connection Error', icon: 'warn' });
                btn.disabled = false;
                btn.innerHTML = origLabel;
            }
        };
    </script>
</body>
</html>
