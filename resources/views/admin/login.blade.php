<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Sign In - DrawGuess</title>
    @php $loginPwaV = \App\Models\Setting::getString('pwa_icon_version', '1'); @endphp
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('assets/pwa/favicon-32x32.png') }}?v={{ $loginPwaV }}">
    <link rel="shortcut icon" href="{{ asset('assets/pwa/favicon.png') }}?v={{ $loginPwaV }}" type="image/png">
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
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4 sm:p-6">
    <div class="bg-white border-[3px] border-ink shadow-[10px_10px_0px_#1e1e1e] p-7 sm:p-9 rounded-2xl w-full max-w-md relative overflow-hidden">
        <div class="h-2.5 bg-pop-yellow border-b-2 border-ink -mx-7 sm:-mx-9 -mt-7 sm:-mt-9 mb-7"></div>

        <div class="flex items-center gap-3.5 mb-7">
            <div class="w-12 h-12 rounded-xl bg-pop-yellow border-2 border-ink shadow-[3px_3px_0px_#1e1e1e] flex items-center justify-center shrink-0">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
            </div>
            <div>
                <h1 class="text-2xl font-bold text-ink leading-tight">DrawGuess Studio</h1>
                <p class="font-mono text-xs text-gray-500 mt-0.5">Administrator authentication</p>
            </div>
        </div>

        @php $errorMsg = session('error') ?? ($errors->any() ? $errors->first() : null); @endphp
        @if($errorMsg)
            <div class="bg-pop-red text-ink p-3.5 rounded-xl border-2 border-ink shadow-[3px_3px_0px_#1e1e1e] mb-6 text-sm font-bold flex items-center gap-2.5">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86l-7.5 13A1.5 1.5 0 004.09 19h15.82a1.5 1.5 0 001.3-2.14l-7.5-13a1.5 1.5 0 00-2.42 0z"/></svg>
                <span>{{ $errorMsg }}</span>
            </div>
        @endif

        @if(request()->filled('msg'))
            <div class="bg-pop-green text-ink p-3.5 rounded-xl border-2 border-ink shadow-[3px_3px_0px_#1e1e1e] mb-6 text-sm font-bold flex items-center gap-2.5">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>{{ request('msg') }}</span>
            </div>
        @endif

        <form method="POST" action="{{ route('admin.login.submit') }}" class="space-y-5">
            @csrf
            <div>
                <label for="username" class="block text-xs font-semibold text-gray-600 mb-1.5">Username</label>
                <input type="text" id="username" name="username" value="{{ old('username') }}" placeholder="Enter admin username"
                    class="w-full border-2 border-ink rounded-xl px-4 py-3 text-sm font-semibold focus:outline-none focus:shadow-[3px_3px_0px_#1e1e1e] transition-shadow bg-paper"
                    required autofocus>
            </div>

            <div>
                <label for="login_password" class="block text-xs font-semibold text-gray-600 mb-1.5">Password</label>
                <div class="relative">
                    <input type="password" name="password" id="login_password" placeholder="Enter password"
                        class="w-full border-2 border-ink rounded-xl px-4 py-3 pr-16 text-sm font-semibold focus:outline-none focus:shadow-[3px_3px_0px_#1e1e1e] transition-shadow bg-paper"
                        required>
                    <button type="button" onclick="togglePwd()" id="pwd-toggle-btn"
                        class="absolute right-3 top-1/2 -translate-y-1/2 font-mono text-xs font-bold text-gray-500 hover:text-ink px-2 py-1 rounded border border-gray-300 bg-white">
                        Show
                    </button>
                </div>
            </div>

            <button type="submit"
                class="w-full bg-pop-yellow hover:bg-yellow-300 text-ink font-bold py-3.5 rounded-xl border-2 border-ink shadow-[4px_4px_0px_#1e1e1e] active:translate-y-0.5 active:shadow-[1px_1px_0px_#1e1e1e] transition-all text-base">
                Sign In to Studio
            </button>
        </form>

        <div class="mt-7 pt-5 border-t-2 border-gray-100 flex items-center justify-between text-xs font-semibold text-gray-500">
            <a href="{{ route('lobby') }}" class="hover:text-ink transition-colors">&larr; Return to Game Lobby</a>
            <span class="font-mono text-[11px]">5 tries / 10m lock</span>
        </div>
    </div>

    <script>
        function togglePwd() {
            const input = document.getElementById('login_password');
            const btn = document.getElementById('pwd-toggle-btn');
            if (!input || !btn) return;
            if (input.type === 'password') {
                input.type = 'text';
                btn.textContent = 'Hide';
            } else {
                input.type = 'password';
                btn.textContent = 'Show';
            }
        }
    </script>
</body>
</html>
