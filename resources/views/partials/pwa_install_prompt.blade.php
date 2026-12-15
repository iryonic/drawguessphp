@php
    $promptSettings = $settings ?? \App\Models\Setting::cached();
    $promptEnabled = ($promptSettings['pwa_enabled'] ?? '1') === '1'
        && ($promptSettings['cms_show_pwa_prompt'] ?? '1') === '1';
    $promptPwaV = (string) ($promptSettings['pwa_icon_version'] ?? '1');
    $promptIconSrc = file_exists(public_path('assets/pwa/icon-192x192.png'))
        ? asset('assets/pwa/icon-192x192.png').'?v='.$promptPwaV
        : asset('assets/pwa/icon-192.png').'?v='.$promptPwaV;
    $promptAppName = (string) ($promptSettings['pwa_app_name'] ?? 'Draw & Guess Royale');
    $promptTitle = (string) ($promptSettings['cms_pwa_title'] ?? 'Install DrawGuess');
    $promptDesc = (string) ($promptSettings['cms_pwa_desc'] ?? 'Add to your home screen for instant full-screen play.');
@endphp

@if($promptEnabled)
    <!-- Single Direct PWA Install Prompt -->
    <div id="pwa-install-prompt" class="fixed bottom-16 lg:bottom-6 left-4 right-4 md:left-auto md:right-8 md:w-96 z-[200] hidden">
        <div class="bg-pop-yellow border-[3px] border-ink rounded-2xl p-4 sm:p-5 shadow-[8px_8px_0px_#1e1e1e] flex flex-col gap-3.5">
            <div class="flex items-center gap-3.5">
                <div class="w-12 h-12 bg-white border-2 border-ink rounded-xl flex items-center justify-center overflow-hidden p-1 shadow-[2px_2px_0px_#1e1e1e] shrink-0">
                    <img src="{{ $promptIconSrc }}" alt="{{ $promptAppName }}" class="pwa-live-icon-img w-full h-full object-contain rounded-lg">
                </div>
                <div class="flex-1 min-w-0">
                    <h3 class="font-black text-sm uppercase tracking-tight leading-none mb-1">{{ $promptTitle }}</h3>
                    <p class="text-xs font-bold text-ink/70 leading-snug line-clamp-2">{{ $promptDesc }}</p>
                </div>
                <button type="button" id="pwa-close" aria-label="Dismiss install banner" class="w-7 h-7 rounded-lg hover:bg-black/10 text-xl font-black text-ink/60 hover:text-ink flex items-center justify-center shrink-0">&times;</button>
            </div>
            <button type="button" id="pwa-install-btn" class="w-full btn-pop bg-ink text-white hover:bg-gray-800 font-black py-2.5 rounded-xl text-xs uppercase tracking-widest transition-colors flex items-center justify-center gap-2">
                <span>Install Now</span>
                <x-icon name="rocket" class="w-4 h-4 shrink-0" />
            </button>
        </div>
    </div>
@endif
