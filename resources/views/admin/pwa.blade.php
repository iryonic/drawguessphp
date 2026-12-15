@extends('admin.layouts.app')

@section('title', 'PWA & App Icons')
@section('page_title', 'PWA & Responsive App Icons Studio')
@section('page_subtitle', 'Upload one master icon to auto-generate adaptive Android, iOS Apple Touch, Windows Tile, macOS & Desktop favicons')

@section('header_actions')
    <div class="flex items-center gap-2 flex-wrap">
        <a href="{{ route('pwa.manifest') }}" target="_blank" rel="noopener" class="studio-btn bg-white hover:bg-pop-blue text-xs font-bold px-3.5 py-2 inline-flex items-center gap-1.5">
            <span>View Manifest</span>
            <x-icon name="external-link" class="w-3.5 h-3.5 shrink-0" />
        </a>
        <form method="POST" action="{{ route('admin.pwa.regenerate') }}">
            @csrf
            <button type="submit" class="studio-btn bg-pop-green/60 hover:bg-pop-green text-xs font-bold px-3.5 py-2">
                Regenerate All Sizes
            </button>
        </form>
        <form method="POST" action="{{ route('admin.pwa.reset') }}" data-confirm="Restore PWA app metadata, install prompt copy, and icon safe-zone colors to defaults?">
            @csrf
            <button type="submit" class="studio-btn bg-white hover:bg-pop-red text-xs font-bold px-3.5 py-2">
                Reset Defaults
            </button>
        </form>
        <button type="submit" form="pwa-form" class="studio-btn bg-pop-yellow hover:bg-amber-300 text-xs sm:text-sm font-bold px-4 py-2">
            Save PWA Settings
        </button>
    </div>
@endsection

@section('content')
@if (! $gd_available)
    <div class="mb-5 bg-pop-red/30 border-2 border-ink rounded-2xl p-4 shadow-[4px_4px_0_#1e1e1e] text-xs font-bold">
        Notice: PHP GD extension is unavailable. Automatic PNG resizing requires GD enabled in php.ini.
    </div>
@endif

@if ($errors->any())
    <div class="mb-5 bg-pop-red/30 border-2 border-ink rounded-2xl p-4 shadow-[4px_4px_0_#1e1e1e]">
        <div class="font-bold text-sm mb-1">Please fix the following PWA errors:</div>
        <ul class="list-disc pl-5 text-xs space-y-0.5 font-medium">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

@php
    $pwaV = (string) ($settings['pwa_icon_version'] ?? '1');
    $masterSrc = asset(ltrim((string) ($settings['pwa_master_icon_path'] ?? 'assets/pwa/icon-512.png'), '/')).'?v='.$pwaV;
    $maskableSrc = file_exists(public_path('assets/pwa/maskable-192x192.png'))
        ? asset('assets/pwa/maskable-192x192.png').'?v='.$pwaV
        : $masterSrc;
    $appleSrc = file_exists(public_path('assets/pwa/apple-touch-icon.png'))
        ? asset('assets/pwa/apple-touch-icon.png').'?v='.$pwaV
        : $masterSrc;
    $winSrc = file_exists(public_path('assets/pwa/icon-144x144.png'))
        ? asset('assets/pwa/icon-144x144.png').'?v='.$pwaV
        : $masterSrc;
    $tabSrc = file_exists(public_path('assets/pwa/favicon-32x32.png'))
        ? asset('assets/pwa/favicon-32x32.png').'?v='.$pwaV
        : $masterSrc;
    $iconBg = (string) ($settings['pwa_icon_bg_color'] ?? '#fdfbf7');
@endphp

<div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
    <!-- Left Column: App Icon Upload, Safe-Zone & Manifest Form -->
    <form id="pwa-form" method="POST" action="{{ route('admin.pwa.update') }}" enctype="multipart/form-data" class="xl:col-span-7 space-y-6">
        @csrf
        @method('PUT')

        <!-- App Icon Upload & Adaptive Generator -->
        <div class="studio-card p-5 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-gray-200 pb-3">
                <div>
                    <h2 class="text-base font-bold">Master App Icon Upload &amp; Adaptive Generator</h2>
                    <p class="text-xs text-gray-500 font-medium">Upload one PNG/JPG/WebP (512×512+ recommended). Automatically generates {{ count($inventory) }} responsive OS icon sizes.</p>
                </div>
                <span class="font-mono text-[10px] font-bold px-2 py-0.5 rounded bg-pop-purple/50 border border-ink self-start">v{{ $pwaV }}</span>
            </div>

            <div class="flex flex-col sm:flex-row items-center gap-4 bg-paper border-2 border-ink/20 rounded-xl p-4">
                <div class="w-24 h-24 shrink-0 rounded-2xl border-2 border-ink bg-white shadow-[4px_4px_0_#1e1e1e] overflow-hidden flex items-center justify-center p-1">
                    <img id="master-icon-preview" src="{{ $masterSrc }}" alt="Master App Icon" class="w-full h-full object-contain rounded-xl">
                </div>
                <div class="flex-1 min-w-0 space-y-2 w-full">
                    <label for="app_icon" class="block text-xs font-bold">Upload New Master Icon (PNG, JPG, WebP &middot; Max 5 MB)</label>
                    <input type="file" id="app_icon" name="app_icon" accept="image/png,image/jpeg,image/webp,image/gif"
                           onchange="previewUploadedIcon(this)"
                           class="block w-full text-xs text-gray-600 file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border-2 file:border-ink file:text-xs file:font-bold file:bg-pop-yellow hover:file:bg-amber-300 cursor-pointer">
                    <p class="text-[11px] text-gray-500 font-medium">Non-square uploads are center-cropped automatically. Also writes <span class="font-mono">public/favicon.ico</span> and updates manifest icons immediately (already-installed OS Home Screen / Desktop shortcuts refresh after reinstalling the app).</p>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="bg-paper border border-gray-300 rounded-xl p-3 flex items-center justify-between gap-2">
                    <div>
                        <label for="pwa_icon_bg_color" class="block text-xs font-bold">Adaptive &amp; iOS Backdrop Fill</label>
                        <span class="text-[10px] text-gray-500 font-medium">Prevents black borders on Apple &amp; maskable icons</span>
                    </div>
                    <div class="flex items-center gap-1.5 shrink-0">
                        <input type="color" id="picker_pwa_icon_bg_color" value="{{ old('pwa_icon_bg_color', $iconBg) }}"
                               oninput="document.getElementById('pwa_icon_bg_color').value = this.value; updateAdaptiveMockups();"
                               class="w-8 h-8 rounded-lg border-2 border-ink cursor-pointer bg-white p-0.5">
                        <input type="text" id="pwa_icon_bg_color" name="pwa_icon_bg_color" maxlength="7" required
                               value="{{ old('pwa_icon_bg_color', $iconBg) }}"
                               oninput="updateAdaptiveMockups()"
                               class="studio-input w-20 px-2 py-1 font-mono text-xs font-bold uppercase">
                    </div>
                </div>

                <div class="bg-paper border border-gray-300 rounded-xl p-3">
                    <div class="flex items-center justify-between mb-1">
                        <label for="pwa_icon_padding_pct" class="text-xs font-bold">Adaptive Maskable Safe Padding</label>
                        <span id="pad-pct-label" class="font-mono text-xs font-bold">{{ old('pwa_icon_padding_pct', $settings['pwa_icon_padding_pct'] ?? '14') }}%</span>
                    </div>
                    <input type="range" id="pwa_icon_padding_pct" name="pwa_icon_padding_pct" min="0" max="25" step="1"
                           value="{{ old('pwa_icon_padding_pct', $settings['pwa_icon_padding_pct'] ?? '14') }}"
                           oninput="document.getElementById('pad-pct-label').textContent = this.value + '%'; updateAdaptiveMockups();"
                           class="w-full accent-ink cursor-pointer">
                </div>
            </div>
        </div>

        <!-- App Identity, Manifest Behavior & Install Banner -->
        <div class="studio-card p-5 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-200 pb-3">
                <div>
                    <h2 class="text-base font-bold">Web App Manifest &amp; Install Prompt</h2>
                    <p class="text-xs text-gray-500 font-medium">Configure installed app naming, screen orientation, and prompt copy.</p>
                </div>
                <div class="flex items-center gap-2">
                    <label class="inline-flex items-center gap-1.5 bg-pop-green/40 border-2 border-ink rounded-xl px-2.5 py-1 cursor-pointer">
                        <input type="checkbox" name="pwa_enabled" value="1"
                               {{ old('pwa_enabled', ($settings['pwa_enabled'] ?? '1') === '1') ? 'checked' : '' }}
                               class="w-4 h-4 accent-ink">
                        <span class="text-xs font-bold">Enable PWA</span>
                    </label>
                    <label class="inline-flex items-center gap-1.5 bg-pop-yellow/50 border-2 border-ink rounded-xl px-2.5 py-1 cursor-pointer">
                        <input type="checkbox" name="cms_show_pwa_prompt" value="1"
                               {{ old('cms_show_pwa_prompt', ($settings['cms_show_pwa_prompt'] ?? '1') === '1') ? 'checked' : '' }}
                               class="w-4 h-4 accent-ink">
                        <span class="text-xs font-bold">Install Banner</span>
                    </label>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="pwa_app_name" class="block text-xs font-bold mb-1">Full App Name</label>
                    <input type="text" id="pwa_app_name" name="pwa_app_name" required maxlength="60"
                           value="{{ old('pwa_app_name', $settings['pwa_app_name'] ?? 'Draw & Guess Royale') }}"
                           class="studio-input w-full px-3 py-2 text-sm font-bold">
                </div>
                <div>
                    <label for="pwa_short_name" class="block text-xs font-bold mb-1">Launcher Short Name (Home Screen)</label>
                    <input type="text" id="pwa_short_name" name="pwa_short_name" required maxlength="24"
                           value="{{ old('pwa_short_name', $settings['pwa_short_name'] ?? 'DrawGuess') }}"
                           class="studio-input w-full px-3 py-2 text-sm font-bold">
                </div>
            </div>

            <div>
                <label for="pwa_description" class="block text-xs font-bold mb-1">App Store / Manifest Description</label>
                <input type="text" id="pwa_description" name="pwa_description" maxlength="240"
                       value="{{ old('pwa_description', $settings['pwa_description'] ?? '') }}"
                       class="studio-input w-full px-3 py-2 text-xs font-semibold">
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                <div>
                    <label for="pwa_display_mode" class="block text-xs font-bold mb-1">Display Mode</label>
                    @php $disp = old('pwa_display_mode', $settings['pwa_display_mode'] ?? 'standalone'); @endphp
                    <select id="pwa_display_mode" name="pwa_display_mode" class="studio-input w-full px-2.5 py-2 text-xs font-bold bg-white">
                        <option value="standalone" {{ $disp === 'standalone' ? 'selected' : '' }}>Standalone</option>
                        <option value="minimal-ui" {{ $disp === 'minimal-ui' ? 'selected' : '' }}>Minimal UI</option>
                        <option value="fullscreen" {{ $disp === 'fullscreen' ? 'selected' : '' }}>Fullscreen</option>
                        <option value="browser" {{ $disp === 'browser' ? 'selected' : '' }}>Browser</option>
                    </select>
                </div>

                <div>
                    <label for="pwa_orientation" class="block text-xs font-bold mb-1">Orientation</label>
                    @php $orient = old('pwa_orientation', $settings['pwa_orientation'] ?? 'any'); @endphp
                    <select id="pwa_orientation" name="pwa_orientation" class="studio-input w-full px-2.5 py-2 text-xs font-bold bg-white">
                        <option value="any" {{ $orient === 'any' ? 'selected' : '' }}>Responsive (Any)</option>
                        <option value="portrait" {{ $orient === 'portrait' ? 'selected' : '' }}>Portrait Lock</option>
                        <option value="landscape" {{ $orient === 'landscape' ? 'selected' : '' }}>Landscape Lock</option>
                    </select>
                </div>

                <div>
                    <label for="pwa_theme_color" class="block text-xs font-bold mb-1">Status Bar Color</label>
                    <div class="flex items-center gap-1">
                        <input type="color" value="{{ old('pwa_theme_color', $settings['pwa_theme_color'] ?? '#ffeb3b') }}"
                               oninput="document.getElementById('pwa_theme_color').value = this.value"
                               class="w-8 h-9 rounded-lg border-2 border-ink cursor-pointer bg-white p-0.5 shrink-0">
                        <input type="text" id="pwa_theme_color" name="pwa_theme_color" maxlength="7" required
                               value="{{ old('pwa_theme_color', $settings['pwa_theme_color'] ?? '#ffeb3b') }}"
                               class="studio-input w-full px-2 py-2 font-mono text-xs font-bold uppercase">
                    </div>
                </div>

                <div>
                    <label for="pwa_background_color" class="block text-xs font-bold mb-1">Splash Bg Color</label>
                    <div class="flex items-center gap-1">
                        <input type="color" value="{{ old('pwa_background_color', $settings['pwa_background_color'] ?? '#fdfbf7') }}"
                               oninput="document.getElementById('pwa_background_color').value = this.value"
                               class="w-8 h-9 rounded-lg border-2 border-ink cursor-pointer bg-white p-0.5 shrink-0">
                        <input type="text" id="pwa_background_color" name="pwa_background_color" maxlength="7" required
                               value="{{ old('pwa_background_color', $settings['pwa_background_color'] ?? '#fdfbf7') }}"
                               class="studio-input w-full px-2 py-2 font-mono text-xs font-bold uppercase">
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-1 border-t border-gray-200">
                <div>
                    <label for="cms_pwa_title" class="block text-xs font-bold mb-1">Install Banner Heading</label>
                    <input type="text" id="cms_pwa_title" name="cms_pwa_title" required maxlength="60"
                           value="{{ old('cms_pwa_title', $settings['cms_pwa_title'] ?? 'Install DrawGuess') }}"
                           class="studio-input w-full px-3 py-2 text-xs font-bold">
                </div>
                <div>
                    <label for="cms_pwa_desc" class="block text-xs font-bold mb-1">Install Banner Subtitle</label>
                    <input type="text" id="cms_pwa_desc" name="cms_pwa_desc" maxlength="200"
                           value="{{ old('cms_pwa_desc', $settings['cms_pwa_desc'] ?? '') }}"
                           class="studio-input w-full px-3 py-2 text-xs font-semibold">
                </div>
            </div>

            <div class="pt-1 flex justify-end">
                <button type="submit" class="studio-btn bg-pop-yellow hover:bg-amber-300 text-xs sm:text-sm font-bold px-6 py-2.5">
                    Save PWA &amp; Generate Icons
                </button>
            </div>
        </div>
    </form>

    <!-- Right Column: Cross-OS Previews + Icon Inventory -->
    <div class="xl:col-span-5 space-y-6">
        <!-- Cross-OS Adaptive Icon Preview Matrix -->
        <div class="studio-card p-5 space-y-4">
            <div class="flex items-center justify-between border-b border-gray-200 pb-3">
                <div>
                    <h2 class="text-base font-bold">Cross-OS Adaptive Icon Preview</h2>
                    <p class="text-xs text-gray-500 font-medium">Live rendering across mobile launchers, desktop tiles &amp; tabs.</p>
                </div>
                <span class="font-mono text-[10px] font-bold px-2 py-0.5 rounded bg-pop-green border border-ink">All OS</span>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 text-center">
                <!-- Android Circle -->
                <div class="bg-paper border border-gray-300 rounded-xl p-3 flex flex-col items-center gap-2">
                    <div class="w-14 h-14 rounded-full border-2 border-ink shadow-[2px_2px_0_#1e1e1e] overflow-hidden flex items-center justify-center" id="mockup-circle-bg" style="background: {{ $iconBg }}">
                        <img id="mockup-circle-img" src="{{ $maskableSrc }}" alt="Android Circle" class="w-full h-full object-cover">
                    </div>
                    <div>
                        <div class="text-[11px] font-bold">Android Circle</div>
                        <div class="font-mono text-[9px] text-gray-500">Maskable 192/512</div>
                    </div>
                </div>

                <!-- Samsung / Android Squircle -->
                <div class="bg-paper border border-gray-300 rounded-xl p-3 flex flex-col items-center gap-2">
                    <div class="w-14 h-14 rounded-[18px] border-2 border-ink shadow-[2px_2px_0_#1e1e1e] overflow-hidden flex items-center justify-center" id="mockup-squircle-bg" style="background: {{ $iconBg }}">
                        <img id="mockup-squircle-img" src="{{ $maskableSrc }}" alt="Android Squircle" class="w-full h-full object-cover">
                    </div>
                    <div>
                        <div class="text-[11px] font-bold">Squircle</div>
                        <div class="font-mono text-[9px] text-gray-500">Pixel / Samsung</div>
                    </div>
                </div>

                <!-- iOS / iPadOS Apple Touch -->
                <div class="bg-paper border border-gray-300 rounded-xl p-3 flex flex-col items-center gap-2">
                    <div class="w-14 h-14 rounded-[13px] border border-gray-300 shadow-md overflow-hidden flex items-center justify-center" style="background: {{ $iconBg }}">
                        <img id="mockup-ios-img" src="{{ $appleSrc }}" alt="iOS Touch Icon" class="w-full h-full object-cover">
                    </div>
                    <div>
                        <div class="text-[11px] font-bold">iOS / iPadOS</div>
                        <div class="font-mono text-[9px] text-gray-500">180×180 Touch</div>
                    </div>
                </div>

                <!-- Windows Tile -->
                <div class="bg-slate-800 text-white border border-ink rounded-xl p-3 flex flex-col items-center gap-2">
                    <div class="w-14 h-14 rounded-none border border-white/25 overflow-hidden flex items-center justify-center" style="background: {{ $iconBg }}">
                        <img id="mockup-win-img" src="{{ $winSrc }}" alt="Windows Start Tile" class="w-full h-full object-cover">
                    </div>
                    <div>
                        <div class="text-[11px] font-bold">Windows 11</div>
                        <div class="font-mono text-[9px] text-slate-300">144×144 Tile</div>
                    </div>
                </div>

                <!-- Light Browser Tab -->
                <div class="bg-gray-100 border border-gray-300 rounded-xl p-3 flex flex-col items-center justify-center gap-2">
                    <div class="w-full bg-white rounded-lg border border-gray-300 px-2 py-1.5 flex items-center gap-1.5 shadow-sm">
                        <img id="mockup-tab-light" src="{{ $tabSrc }}" alt="Tab Light" class="w-4 h-4 shrink-0 rounded-sm">
                        <span class="text-[10px] font-bold truncate">DrawGuess</span>
                    </div>
                    <div>
                        <div class="text-[11px] font-bold">Tab (Light)</div>
                        <div class="font-mono text-[9px] text-gray-500">16×16 &amp; 32×32</div>
                    </div>
                </div>

                <!-- Dark Browser Tab -->
                <div class="bg-slate-900 text-white border border-ink rounded-xl p-3 flex flex-col items-center justify-center gap-2">
                    <div class="w-full bg-slate-800 rounded-lg border border-slate-700 px-2 py-1.5 flex items-center gap-1.5">
                        <img id="mockup-tab-dark" src="{{ $tabSrc }}" alt="Tab Dark" class="w-4 h-4 shrink-0 rounded-sm">
                        <span class="text-[10px] font-bold truncate">DrawGuess</span>
                    </div>
                    <div>
                        <div class="text-[11px] font-bold">Tab (Dark)</div>
                        <div class="font-mono text-[9px] text-slate-400">macOS / Chrome</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Generated Sizes Inventory -->
        <div class="studio-card p-5 space-y-3">
            <div class="flex items-center justify-between border-b border-gray-200 pb-3">
                <div>
                    <h2 class="text-base font-bold">Generated Responsive Sizes</h2>
                    <p class="text-xs text-gray-500 font-medium">Stored in <span class="font-mono">public/assets/pwa/</span></p>
                </div>
                <span class="font-mono text-[11px] font-bold px-2 py-0.5 rounded bg-gray-100 border border-ink">
                    {{ collect($inventory)->where('exists', true)->count() }}/{{ count($inventory) }} ready
                </span>
            </div>

            <div class="max-h-[340px] overflow-y-auto pr-1 divide-y divide-gray-100 text-xs">
                @foreach($inventory as $item)
                    <div class="py-2 flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div class="w-8 h-8 rounded-lg border border-ink/30 bg-white flex items-center justify-center shrink-0 overflow-hidden p-0.5">
                                @if($item['exists'])
                                    <img src="{{ asset($item['path']) }}?v={{ $pwaV }}" alt="{{ $item['filename'] }}" class="w-full h-full object-contain">
                                @else
                                    <span class="text-[9px] font-mono text-gray-400">—</span>
                                @endif
                            </div>
                            <div class="min-w-0">
                                <div class="font-mono text-[11px] font-bold truncate">{{ $item['filename'] }}</div>
                                <div class="text-[10px] text-gray-500 font-medium truncate">{{ $item['os'] }} &bull; {{ $item['purpose'] }}</div>
                            </div>
                        </div>
                        <div class="text-right shrink-0 font-mono text-[10px]">
                            <div class="font-bold">{{ $item['size'] }}×{{ $item['size'] }}</div>
                            <div class="{{ $item['exists'] ? 'text-emerald-700' : 'text-red-600' }}">
                                {{ $item['exists'] ? $item['size_kb'].' KB' : 'Missing' }}
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>

<script>
function previewUploadedIcon(input) {
    if (!input.files || !input.files[0]) return;
    const reader = new FileReader();
    reader.onload = function (e) {
        const src = e.target.result;
        ['master-icon-preview', 'mockup-circle-img', 'mockup-squircle-img', 'mockup-ios-img', 'mockup-win-img', 'mockup-tab-light', 'mockup-tab-dark'].forEach(id => {
            const img = document.getElementById(id);
            if (img) img.src = src;
        });
    };
    reader.readAsDataURL(input.files[0]);
}

function updateAdaptiveMockups() {
    const bg = document.getElementById('pwa_icon_bg_color')?.value || '#fdfbf7';
    const circleBg = document.getElementById('mockup-circle-bg');
    const sqBg = document.getElementById('mockup-squircle-bg');
    if (circleBg) circleBg.style.background = bg;
    if (sqBg) sqBg.style.background = bg;
}
</script>
@endsection
