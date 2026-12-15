@extends('admin.layouts.app')

@section('title', 'Theme & Customize')
@section('page_title', 'Theme & Appearance Studio')
@section('page_subtitle', 'Fine-tune color systems, contrast, patterns, fonts, geometry, branding assets, drawing tools, and custom CSS')

@section('header_actions')
    <div class="flex items-center gap-2 flex-wrap">
        <button type="button" onclick="exportThemeJson()" class="studio-btn bg-white hover:bg-pop-blue text-xs font-bold px-3 py-2">
            Export JSON
        </button>
        <label class="studio-btn bg-white hover:bg-pop-purple/50 text-xs font-bold px-3 py-2 cursor-pointer">
            Import JSON
            <input type="file" id="import-theme-file" accept=".json,application/json" class="hidden" onchange="importThemeJson(this)">
        </label>
        <form method="POST" action="{{ route('admin.customize.reset') }}" data-confirm="Restore all theme colors, palette swatches, brush defaults, canvas controls, and custom CSS to factory defaults?">
            @csrf
            <button type="submit" class="studio-btn bg-white hover:bg-pop-red text-xs font-bold px-3.5 py-2">
                Reset Defaults
            </button>
        </form>
        <button type="submit" form="customize-form" class="studio-btn bg-pop-yellow hover:bg-amber-300 text-xs sm:text-sm font-bold px-4 py-2">
            Save Customizations
        </button>
    </div>
@endsection

@section('content')
@php
    $pat = old('theme_bg_pattern', $settings['theme_bg_pattern'] ?? 'dots');
    $font = old('theme_font_family', $settings['theme_font_family'] ?? 'Fredoka');
    $monoFont = old('theme_mono_font', $settings['theme_mono_font'] ?? 'JetBrains Mono');
    $headingFonts = ['Fredoka', 'Space Grotesk', 'Plus Jakarta Sans', 'Nunito', 'Comic Neue', 'Poppins', 'Outfit', 'Bricolage Grotesque'];
    $monoFonts = ['JetBrains Mono', 'Fira Code', 'IBM Plex Mono', 'Space Mono'];

    $surfaceFields = [
        ['key' => 'theme_bg_color', 'label' => 'Page Backdrop', 'hint' => 'Body & results backdrop'],
        ['key' => 'theme_card_bg', 'label' => 'Card Surface', 'hint' => 'Lobby & results cards'],
        ['key' => 'theme_input_bg', 'label' => 'Input & Chat Fill', 'hint' => 'Textboxes & guess bars'],
        ['key' => 'theme_ink_color', 'label' => 'Ink & Borders', 'hint' => 'Primary text & outlines'],
        ['key' => 'theme_pattern_color', 'label' => 'Pattern Tint', 'hint' => 'Dots, grid & hatch ink'],
        ['key' => 'theme_avatar_selected_bg', 'label' => 'Active Avatar Fill', 'hint' => 'Lobby picked tile bg'],
        ['key' => 'game_canvas_bg', 'label' => 'Drawing Paper Fill', 'hint' => 'Canvas & PNG export bg'],
    ];

    $accentFields = [
        ['key' => 'theme_accent_yellow', 'label' => 'Accent Yellow', 'hint' => 'Primary CTA & 1st podium'],
        ['key' => 'theme_accent_blue', 'label' => 'Accent Blue', 'hint' => 'Create button & rank tabs'],
        ['key' => 'theme_accent_pink', 'label' => 'Accent Pink', 'hint' => 'Join button & chat header'],
        ['key' => 'theme_accent_green', 'label' => 'Accent Green', 'hint' => 'Quick Play & guess wins'],
        ['key' => 'theme_accent_purple', 'label' => 'Accent Purple', 'hint' => 'Gallery & round badges'],
        ['key' => 'theme_accent_orange', 'label' => 'Accent Orange', 'hint' => 'Hero ribbon & players cap'],
    ];

    $toolToggles = [
        ['key' => 'game_enable_eraser', 'label' => 'Eraser Tool', 'desc' => 'Paint with canvas paper color (E)', 'default' => '1'],
        ['key' => 'game_enable_fill', 'label' => 'Fill Bucket', 'desc' => 'Flood-fill closed areas (G)', 'default' => '1'],
        ['key' => 'game_enable_shapes', 'label' => 'Geometric Shapes', 'desc' => 'Line (L), Rectangle (R), Circle (C)', 'default' => '1'],
        ['key' => 'game_enable_undo', 'label' => 'Undo Stroke', 'desc' => 'Revert last stroke or fill (Ctrl+Z)', 'default' => '1'],
        ['key' => 'game_enable_clear', 'label' => 'Clear Canvas', 'desc' => 'Trash button wipes full canvas', 'default' => '1'],
        ['key' => 'game_enable_download', 'label' => 'PNG Sketch Export', 'desc' => 'Download live canvas PNG button', 'default' => '1'],
        ['key' => 'game_show_confetti', 'label' => 'Confetti Bursts', 'desc' => 'Correct guess & podium confetti', 'default' => '1'],
    ];
@endphp

<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@600;700;800&family=Comic+Neue:wght@400;700&family=Fira+Code:wght@500;700&family=IBM+Plex+Mono:wght@500;700&family=Nunito:wght@400;700;900&family=Outfit:wght@500;700;800&family=Plus+Jakarta+Sans:wght@500;700;800&family=Poppins:wght@500;700;800&family=Space+Grotesk:wght@500;700&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">

@if ($errors->any())
    <div class="mb-5 bg-pop-red/30 border-2 border-ink rounded-2xl p-4 shadow-[4px_4px_0_#1e1e1e]">
        <div class="font-bold text-sm mb-1">Please fix the following customization errors:</div>
        <ul class="list-disc pl-5 text-xs space-y-0.5 font-medium">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<!-- Sticky Studio Section Navigation -->
<div class="mb-6 bg-white border-2 border-ink rounded-2xl p-2 shadow-[4px_4px_0_#1e1e1e] flex flex-wrap items-center justify-between gap-2">
    <div class="flex flex-wrap items-center gap-1.5" id="studio-tab-bar">
        <button type="button" onclick="filterCustomizeSection('all', this)" class="studio-section-tab px-3 py-1.5 rounded-xl border-2 border-ink bg-pop-yellow text-xs font-bold">All Controls</button>
        <button type="button" onclick="filterCustomizeSection('colors', this)" class="studio-section-tab px-3 py-1.5 rounded-xl border-2 border-transparent hover:border-ink/40 text-xs font-bold text-gray-600">Colors &amp; Contrast</button>
        <button type="button" onclick="filterCustomizeSection('pattern', this)" class="studio-section-tab px-3 py-1.5 rounded-xl border-2 border-transparent hover:border-ink/40 text-xs font-bold text-gray-600">Pattern &amp; Typography</button>
        <button type="button" onclick="filterCustomizeSection('branding', this)" class="studio-section-tab px-3 py-1.5 rounded-xl border-2 border-transparent hover:border-ink/40 text-xs font-bold text-gray-600">Brand Assets</button>
        <button type="button" onclick="filterCustomizeSection('canvas', this)" class="studio-section-tab px-3 py-1.5 rounded-xl border-2 border-transparent hover:border-ink/40 text-xs font-bold text-gray-600">Canvas &amp; Gameplay</button>
        <button type="button" onclick="filterCustomizeSection('css', this)" class="studio-section-tab px-3 py-1.5 rounded-xl border-2 border-transparent hover:border-ink/40 text-xs font-bold text-gray-600">Custom CSS</button>
    </div>
    <div id="contrast-status-pill" class="font-mono text-[11px] font-bold px-2.5 py-1 rounded-lg border border-ink bg-pop-green/50">
        WCAG Check...
    </div>
</div>

<form id="customize-form" method="POST" action="{{ route('admin.customize.update') }}" enctype="multipart/form-data" class="space-y-6">
    @csrf
    @method('PUT')

    <!-- 1-Click Presets + Multi-Context Live Preview Stage -->
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
        <div class="xl:col-span-7 studio-card p-5 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-gray-200 pb-3">
                <div>
                    <h2 class="text-base font-bold">1-Click Theme Presets</h2>
                    <p class="text-xs text-gray-500 font-medium">Load a full color, pattern, font, geometry &amp; canvas preset, then customize every token below.</p>
                </div>
                <span class="font-mono text-[10px] font-bold uppercase px-2 py-0.5 rounded bg-pop-blue/30 border border-ink self-start">6 Curated Themes</span>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                <button type="button" onclick="applyThemePreset('sketchbook')" class="studio-btn bg-[#fdfbf7] p-3 text-left">
                    <div class="flex items-center gap-1.5 mb-2">
                        <span class="w-4 h-4 rounded-full border border-ink bg-[#ffeb3b]"></span>
                        <span class="w-4 h-4 rounded-full border border-ink bg-[#4fc3f7]"></span>
                        <span class="w-4 h-4 rounded-full border border-ink bg-[#ff80ab]"></span>
                        <span class="w-4 h-4 rounded-full border border-ink bg-[#b9f6ca]"></span>
                    </div>
                    <div class="text-xs font-bold">Sketchbook</div>
                    <div class="text-[10px] text-gray-500 font-medium">Dots &bull; Fredoka &bull; 24px</div>
                </button>

                <button type="button" onclick="applyThemePreset('mint')" class="studio-btn bg-[#f0fdf4] p-3 text-left">
                    <div class="flex items-center gap-1.5 mb-2">
                        <span class="w-4 h-4 rounded-full border border-ink bg-[#fde047]"></span>
                        <span class="w-4 h-4 rounded-full border border-ink bg-[#86efac]"></span>
                        <span class="w-4 h-4 rounded-full border border-ink bg-[#7dd3fc]"></span>
                        <span class="w-4 h-4 rounded-full border border-ink bg-[#f9a8d4]"></span>
                    </div>
                    <div class="text-xs font-bold">Mint Pastel</div>
                    <div class="text-[10px] text-gray-500 font-medium">Dots &bull; Nunito &bull; 26px</div>
                </button>

                <button type="button" onclick="applyThemePreset('arcade')" class="studio-btn bg-[#fefce8] p-3 text-left">
                    <div class="flex items-center gap-1.5 mb-2">
                        <span class="w-4 h-4 rounded-full border border-ink bg-[#facc15]"></span>
                        <span class="w-4 h-4 rounded-full border border-ink bg-[#06b6d4]"></span>
                        <span class="w-4 h-4 rounded-full border border-ink bg-[#ec4899]"></span>
                        <span class="w-4 h-4 rounded-full border border-ink bg-[#22c55e]"></span>
                    </div>
                    <div class="text-xs font-bold">Retro Arcade</div>
                    <div class="text-[10px] text-gray-500 font-medium">Grid &bull; Space Grotesk</div>
                </button>

                <button type="button" onclick="applyThemePreset('blueprint')" class="studio-btn bg-[#eff6ff] p-3 text-left">
                    <div class="flex items-center gap-1.5 mb-2">
                        <span class="w-4 h-4 rounded-full border border-ink bg-[#fef08a]"></span>
                        <span class="w-4 h-4 rounded-full border border-ink bg-[#60a5fa]"></span>
                        <span class="w-4 h-4 rounded-full border border-ink bg-[#fb7185]"></span>
                        <span class="w-4 h-4 rounded-full border border-ink bg-[#6ee7b7]"></span>
                    </div>
                    <div class="text-xs font-bold">Sky Blueprint</div>
                    <div class="text-[10px] text-gray-500 font-medium">Crosshatch &bull; Jakarta Sans</div>
                </button>

                <button type="button" onclick="applyThemePreset('sunset')" class="studio-btn bg-[#fff7ed] p-3 text-left">
                    <div class="flex items-center gap-1.5 mb-2">
                        <span class="w-4 h-4 rounded-full border border-ink bg-[#fbbf24]"></span>
                        <span class="w-4 h-4 rounded-full border border-ink bg-[#fb7185]"></span>
                        <span class="w-4 h-4 rounded-full border border-ink bg-[#38bdf8]"></span>
                        <span class="w-4 h-4 rounded-full border border-ink bg-[#fdba74]"></span>
                    </div>
                    <div class="text-xs font-bold">Sunset Coral</div>
                    <div class="text-[10px] text-gray-500 font-medium">Diagonal &bull; Outfit</div>
                </button>

                <button type="button" onclick="applyThemePreset('comic')" class="studio-btn bg-[#faf5ff] p-3 text-left">
                    <div class="flex items-center gap-1.5 mb-2">
                        <span class="w-4 h-4 rounded-full border border-ink bg-[#fde047]"></span>
                        <span class="w-4 h-4 rounded-full border border-ink bg-[#c084fc]"></span>
                        <span class="w-4 h-4 rounded-full border border-ink bg-[#f472b6]"></span>
                        <span class="w-4 h-4 rounded-full border border-ink bg-[#4ade80]"></span>
                    </div>
                    <div class="text-xs font-bold">Comic Pop</div>
                    <div class="text-[10px] text-gray-500 font-medium">Dots &bull; Bricolage &bull; Bold</div>
                </button>
            </div>
        </div>

        <!-- Tabbed Live Surface Preview -->
        <div class="xl:col-span-5 studio-card p-4 space-y-3">
            <div class="flex items-center justify-between gap-2 flex-wrap">
                <span class="text-xs font-bold uppercase tracking-wider text-gray-500">Live Surface Preview</span>
                <div class="flex items-center gap-1 bg-paper border border-ink/30 rounded-lg p-0.5 text-[11px] font-bold">
                    <button type="button" onclick="switchPreviewMode('lobby', this)" class="preview-mode-btn px-2 py-0.5 rounded bg-ink text-white">Lobby</button>
                    <button type="button" onclick="switchPreviewMode('canvas', this)" class="preview-mode-btn px-2 py-0.5 rounded text-gray-600">Canvas</button>
                    <button type="button" onclick="switchPreviewMode('podium', this)" class="preview-mode-btn px-2 py-0.5 rounded text-gray-600">Podium</button>
                </div>
            </div>

            <div id="theme-preview-stage" class="p-4 rounded-xl border-2 border-dashed border-gray-300 transition-all">
                <!-- Preview 1: Lobby -->
                <div id="preview-pane-lobby" class="transition-all">
                    <div id="theme-preview-card" class="p-4 transition-all space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <span id="preview-badge" class="text-[11px] font-bold px-2.5 py-0.5 rounded-full">Draw &amp; Guess</span>
                            <span id="preview-pill" class="text-[10px] font-mono font-bold px-2 py-0.5 rounded">3 ROUNDS</span>
                        </div>
                        <div class="flex items-center gap-2.5">
                            <div id="preview-avatar-sel" class="w-9 h-9 rounded-xl flex items-center justify-center text-lg shrink-0">🦊</div>
                            <div id="preview-input-box" class="flex-1 px-3 py-1.5 text-xs font-bold rounded-lg">PLAYER ONE</div>
                        </div>
                        <div class="flex items-center gap-2">
                            <span id="preview-btn-primary" class="text-[11px] font-bold px-3 py-1.5 flex-1 text-center">Create Room</span>
                            <span id="preview-btn-secondary" class="text-[11px] font-bold px-3 py-1.5">Join</span>
                        </div>
                    </div>
                </div>

                <!-- Preview 2: Game Canvas & Toolbar -->
                <div id="preview-pane-canvas" class="hidden space-y-2.5">
                    <div id="preview-canvas-surface" class="h-28 p-3 flex flex-col justify-between transition-all">
                        <div class="flex items-center justify-between">
                            <span id="preview-word-pill" class="text-[10px] font-mono font-bold px-2 py-0.5 rounded border">_ A _ T _ _</span>
                            <span id="preview-brush-sample" class="rounded-full block"></span>
                        </div>
                        <svg viewBox="0 0 180 42" class="w-full h-11 opacity-80">
                            <path d="M12 32 C 38 6, 62 36, 94 16 S 142 8, 168 28" fill="none" stroke="currentColor" stroke-width="4" stroke-linecap="round"/>
                        </svg>
                    </div>
                    <div class="bg-white border-2 border-ink rounded-xl p-2 flex items-center justify-between gap-2">
                        <div id="preview-palette-mini" class="flex items-center gap-1 overflow-hidden"></div>
                        <div id="preview-tools-mini" class="flex items-center gap-1 text-[10px] font-bold shrink-0"></div>
                    </div>
                </div>

                <!-- Preview 3: Victory Podium -->
                <div id="preview-pane-podium" class="hidden">
                    <div id="preview-podium-card" class="p-3.5 transition-all">
                        <div class="text-center text-xs font-black mb-2">Final Standings</div>
                        <div class="grid grid-cols-3 gap-2 items-end text-center text-[10px] font-bold">
                            <div id="preview-pod-2" class="p-2 rounded-t-lg border-2">2nd<br><span class="font-mono">210</span></div>
                            <div id="preview-pod-1" class="p-3 rounded-t-lg border-2"><span class="inline-flex items-center justify-center gap-1"><x-icon name="crown" class="w-3.5 h-3.5 shrink-0" /><span>1st</span></span><br><span class="font-mono">340</span></div>
                            <div id="preview-pod-3" class="p-1.5 rounded-t-lg border-2">3rd<br><span class="font-mono">120</span></div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="flex items-center justify-between text-[11px] text-gray-500 font-medium px-0.5">
                <span>Body Contrast: <strong id="contrast-body-score" class="font-mono text-ink">—</strong></span>
                <span>Card Contrast: <strong id="contrast-card-score" class="font-mono text-ink">—</strong></span>
            </div>
        </div>
    </div>

    <!-- SECTION: Colors & Contrast -->
    <div class="customize-section studio-card p-5 space-y-5" data-section="colors">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-gray-200 pb-3">
            <div>
                <h2 class="text-base font-bold">Surface, Component &amp; Pop Accent Colors</h2>
                <p class="text-xs text-gray-500 font-medium">All CSS variables sync live across Lobby, Game Room, Modals, How to Play, Feedback &amp; CMS pages.</p>
            </div>
            <span class="font-mono text-[10px] font-bold px-2.5 py-1 rounded bg-paper border border-ink/30 self-start">13 Color Tokens</span>
        </div>

        <div class="space-y-4">
            <div>
                <h3 class="text-xs font-black uppercase tracking-wider text-gray-500 mb-2.5">Surfaces, Canvas Paper &amp; Ink</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-3">
                    @foreach($surfaceFields as $cf)
                        @php $val = old($cf['key'], $settings[$cf['key']] ?? '#ffffff'); @endphp
                        <div class="bg-paper border border-gray-300 rounded-xl p-2.5 flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <label for="input_{{ $cf['key'] }}" class="block text-xs font-bold truncate">{{ $cf['label'] }}</label>
                                <span class="block text-[10px] text-gray-500 truncate">{{ $cf['hint'] }}</span>
                            </div>
                            <div class="flex items-center gap-1.5 shrink-0">
                                <input type="color" id="picker_{{ $cf['key'] }}" value="{{ $val }}"
                                       oninput="syncColorText('{{ $cf['key'] }}', this.value)"
                                       class="w-8 h-8 rounded-lg border-2 border-ink cursor-pointer bg-white p-0.5">
                                <input type="text" id="input_{{ $cf['key'] }}" name="{{ $cf['key'] }}" value="{{ $val }}"
                                       maxlength="7" required
                                       oninput="syncColorPicker('{{ $cf['key'] }}', this.value)"
                                       class="studio-input w-[74px] px-1.5 py-1 font-mono text-[11px] font-bold uppercase">
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div>
                <h3 class="text-xs font-black uppercase tracking-wider text-gray-500 mb-2.5">Pop Accents &amp; Component Highlights</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                    @foreach($accentFields as $cf)
                        @php $val = old($cf['key'], $settings[$cf['key']] ?? '#ffffff'); @endphp
                        <div class="bg-paper border border-gray-300 rounded-xl p-2.5 flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <label for="input_{{ $cf['key'] }}" class="block text-xs font-bold truncate">{{ $cf['label'] }}</label>
                                <span class="block text-[10px] text-gray-500 truncate">{{ $cf['hint'] }}</span>
                            </div>
                            <div class="flex items-center gap-1.5 shrink-0">
                                <input type="color" id="picker_{{ $cf['key'] }}" value="{{ $val }}"
                                       oninput="syncColorText('{{ $cf['key'] }}', this.value)"
                                       class="w-8 h-8 rounded-lg border-2 border-ink cursor-pointer bg-white p-0.5">
                                <input type="text" id="input_{{ $cf['key'] }}" name="{{ $cf['key'] }}" value="{{ $val }}"
                                       maxlength="7" required
                                       oninput="syncColorPicker('{{ $cf['key'] }}', this.value)"
                                       class="studio-input w-[74px] px-1.5 py-1 font-mono text-[11px] font-bold uppercase">
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <!-- SECTION: Pattern, Typography & Geometry -->
    <div class="customize-section grid grid-cols-1 lg:grid-cols-2 gap-6" data-section="pattern">
        <!-- Pattern & Spacing -->
        <div class="studio-card p-5 space-y-4">
            <div class="border-b border-gray-200 pb-3">
                <h2 class="text-base font-bold">Backdrop Texture &amp; Spacing</h2>
                <p class="text-xs text-gray-500 font-medium">Choose a repeating backdrop pattern and scale its grid interval.</p>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-5 gap-2">
                @php
                    $patternTiles = [
                        'dots' => ['label' => 'Dots', 'css' => 'radial-gradient(#94a3b8 1.5px, transparent 1.5px); background-size: 10px 10px;'],
                        'grid' => ['label' => 'Grid', 'css' => 'linear-gradient(to right, rgba(148,163,184,0.4) 1px, transparent 1px), linear-gradient(to bottom, rgba(148,163,184,0.4) 1px, transparent 1px); background-size: 10px 10px;'],
                        'diagonal' => ['label' => 'Diagonal', 'css' => 'repeating-linear-gradient(-45deg, rgba(148,163,184,0.35) 0 1.5px, transparent 1.5px 8px);'],
                        'cross' => ['label' => 'Cross', 'css' => 'radial-gradient(#64748b 1.3px, transparent 1.3px), linear-gradient(to right, rgba(148,163,184,0.28) 1px, transparent 1px); background-size: 10px 10px;'],
                        'clean' => ['label' => 'Clean', 'css' => 'none;'],
                    ];
                @endphp
                @foreach($patternTiles as $pVal => $pMeta)
                    <button type="button" onclick="selectPatternTile('{{ $pVal }}')" data-pattern-tile="{{ $pVal }}"
                            class="pattern-tile-btn rounded-xl border-2 p-2 text-center transition-all {{ $pat === $pVal ? 'border-ink bg-pop-yellow/35 shadow-[2px_2px_0_#1e1e1e]' : 'border-gray-300 bg-white hover:border-ink' }}">
                        <div class="h-10 rounded-lg border border-ink/20 bg-paper mb-1.5" style="background-image: {{ $pMeta['css'] }}"></div>
                        <span class="text-[11px] font-bold">{{ $pMeta['label'] }}</span>
                    </button>
                @endforeach
            </div>

            <select id="theme_bg_pattern" name="theme_bg_pattern" onchange="updateThemePreview(); syncPatternTiles();" class="hidden">
                @foreach($patternTiles as $pVal => $pMeta)
                    <option value="{{ $pVal }}" {{ $pat === $pVal ? 'selected' : '' }}>{{ $pMeta['label'] }}</option>
                @endforeach
            </select>

            <div class="bg-paper border border-gray-300 rounded-xl p-3">
                <div class="flex items-center justify-between mb-1">
                    <label for="theme_pattern_size" class="text-xs font-bold">Pattern Interval Size</label>
                    <span id="pattern-size-val" class="font-mono text-xs font-bold">{{ old('theme_pattern_size', $settings['theme_pattern_size'] ?? '24') }}px</span>
                </div>
                <input type="range" id="theme_pattern_size" name="theme_pattern_size" min="12" max="48" step="2"
                       value="{{ old('theme_pattern_size', $settings['theme_pattern_size'] ?? '24') }}"
                       oninput="document.getElementById('pattern-size-val').textContent = this.value + 'px'; updateThemePreview();"
                       class="w-full accent-ink cursor-pointer">
            </div>
        </div>

        <!-- Typography & Geometry -->
        <div class="studio-card p-5 space-y-4">
            <div class="border-b border-gray-200 pb-3">
                <h2 class="text-base font-bold">Typography &amp; Neo-Brutalist Geometry</h2>
                <p class="text-xs text-gray-500 font-medium">Configure UI &amp; score monospace fonts, stroke thickness, corners, and shadows.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                <div>
                    <label for="theme_font_family" class="block text-xs font-bold mb-1">UI &amp; Heading Font</label>
                    <select id="theme_font_family" name="theme_font_family" onchange="updateThemePreview()" class="studio-input w-full px-3 py-2 text-sm font-semibold bg-white">
                        @foreach($headingFonts as $f)
                            <option value="{{ $f }}" {{ $font === $f ? 'selected' : '' }}>{{ $f }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="theme_mono_font" class="block text-xs font-bold mb-1">Timer &amp; Score Mono Font</label>
                    <select id="theme_mono_font" name="theme_mono_font" onchange="updateThemePreview()" class="studio-input w-full px-3 py-2 text-sm font-semibold bg-white">
                        @foreach($monoFonts as $mf)
                            <option value="{{ $mf }}" {{ $monoFont === $mf ? 'selected' : '' }}>{{ $mf }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- Live Typography Specimen -->
            <div id="font-specimen-box" class="bg-paper border border-ink/25 rounded-xl px-3.5 py-2.5 flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <div id="font-specimen-title" class="text-sm font-extrabold truncate">Sketch fast, guess faster!</div>
                    <div class="text-[11px] text-gray-500 truncate">Aa Bb Cc 0123456789</div>
                </div>
                <span id="font-specimen-mono" class="text-xs font-bold px-2 py-1 rounded bg-pop-yellow border border-ink shrink-0">00:45 &bull; +50 PTS</span>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-1">
                <div>
                    <div class="flex justify-between text-[11px] font-bold mb-1">
                        <label for="theme_border_width">Border</label>
                        <span id="lbl_border" class="font-mono">{{ old('theme_border_width', $settings['theme_border_width'] ?? '3') }}px</span>
                    </div>
                    <input type="range" id="theme_border_width" name="theme_border_width" min="2" max="5"
                           value="{{ old('theme_border_width', $settings['theme_border_width'] ?? '3') }}"
                           oninput="document.getElementById('lbl_border').textContent = this.value + 'px'; updateThemePreview();"
                           class="w-full accent-ink cursor-pointer">
                </div>
                <div>
                    <div class="flex justify-between text-[11px] font-bold mb-1">
                        <label for="theme_card_radius">Card Radius</label>
                        <span id="lbl_card_radius" class="font-mono">{{ old('theme_card_radius', $settings['theme_card_radius'] ?? '24') }}px</span>
                    </div>
                    <input type="range" id="theme_card_radius" name="theme_card_radius" min="8" max="32"
                           value="{{ old('theme_card_radius', $settings['theme_card_radius'] ?? '24') }}"
                           oninput="document.getElementById('lbl_card_radius').textContent = this.value + 'px'; updateThemePreview();"
                           class="w-full accent-ink cursor-pointer">
                </div>
                <div>
                    <div class="flex justify-between text-[11px] font-bold mb-1">
                        <label for="theme_btn_radius">Btn Radius</label>
                        <span id="lbl_btn_radius" class="font-mono">{{ old('theme_btn_radius', $settings['theme_btn_radius'] ?? '14') }}px</span>
                    </div>
                    <input type="range" id="theme_btn_radius" name="theme_btn_radius" min="4" max="24"
                           value="{{ old('theme_btn_radius', $settings['theme_btn_radius'] ?? '14') }}"
                           oninput="document.getElementById('lbl_btn_radius').textContent = this.value + 'px'; updateThemePreview();"
                           class="w-full accent-ink cursor-pointer">
                </div>
                <div>
                    <div class="flex justify-between text-[11px] font-bold mb-1">
                        <label for="theme_shadow_depth">Shadow</label>
                        <span id="lbl_shadow" class="font-mono">{{ old('theme_shadow_depth', $settings['theme_shadow_depth'] ?? '8') }}px</span>
                    </div>
                    <input type="range" id="theme_shadow_depth" name="theme_shadow_depth" min="0" max="12"
                           value="{{ old('theme_shadow_depth', $settings['theme_shadow_depth'] ?? '8') }}"
                           oninput="document.getElementById('lbl_shadow').textContent = this.value + 'px'; updateThemePreview();"
                           class="w-full accent-ink cursor-pointer">
                </div>
            </div>
        </div>
    </div>

    <!-- SECTION: Brand Logo & Favicon -->
    <div class="customize-section studio-card p-5 space-y-4" data-section="branding">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-gray-200 pb-3">
            <div>
                <h2 class="text-base font-bold">Brand Logo &amp; Favicon</h2>
                <p class="text-xs text-gray-500 font-medium">Upload custom imagery or supply a URL/path (`assets/...` or `https://...`). Leave Custom Favicon blank to use your PWA Studio App Icon.</p>
            </div>
            <a href="{{ route('admin.pwa.index') }}" class="studio-btn bg-paper hover:bg-pop-yellow text-xs font-bold px-3 py-1.5 self-start">
                Manage PWA App Icons &rarr;
            </a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="bg-paper border border-gray-300 rounded-xl p-3.5 space-y-2.5">
                <div class="flex items-center justify-between">
                    <label for="brand_logo_url" class="text-xs font-bold">Header / Lobby Brand Logo</label>
                    @if(!empty($settings['brand_logo_url']))
                        @php
                            $logoSrc = preg_match('/^https?:\/\//i', $settings['brand_logo_url'])
                                ? $settings['brand_logo_url']
                                : asset(ltrim($settings['brand_logo_url'], '/'));
                        @endphp
                        <img src="{{ $logoSrc }}" alt="Brand logo preview" class="h-7 w-auto rounded border border-ink bg-white object-contain px-1">
                    @endif
                </div>
                <div class="flex gap-1.5">
                    <input type="text" id="brand_logo_url" name="brand_logo_url"
                           value="{{ old('brand_logo_url', $settings['brand_logo_url'] ?? '') }}"
                           placeholder="Leave blank for default text badge"
                           class="studio-input flex-1 min-w-0 px-2.5 py-1.5 font-mono text-xs">
                    <button type="button" onclick="document.getElementById('brand_logo_url').value=''" class="px-2.5 py-1 text-[11px] font-bold border border-ink rounded-lg bg-white hover:bg-gray-100">Clear</button>
                </div>
                <input type="file" name="logo_file" accept="image/png,image/jpeg,image/webp,image/gif"
                       class="block w-full text-[11px] text-gray-600 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border file:border-ink file:text-xs file:font-bold file:bg-pop-blue/40 hover:file:bg-pop-blue cursor-pointer">
            </div>

            <div class="bg-paper border border-gray-300 rounded-xl p-3.5 space-y-2.5">
                <div class="flex items-center justify-between">
                    <label for="brand_favicon_url" class="text-xs font-bold">Tab Favicon Override (Optional)</label>
                    @if(!empty($settings['brand_favicon_url']))
                        @php
                            $favSrc = preg_match('/^https?:\/\//i', $settings['brand_favicon_url'])
                                ? $settings['brand_favicon_url']
                                : asset(ltrim($settings['brand_favicon_url'], '/'));
                        @endphp
                        <img src="{{ $favSrc }}" alt="Favicon preview" class="h-7 w-7 rounded border border-ink bg-white object-contain">
                    @endif
                </div>
                <div class="flex gap-1.5">
                    <input type="text" id="brand_favicon_url" name="brand_favicon_url"
                           value="{{ old('brand_favicon_url', $settings['brand_favicon_url'] ?? '') }}"
                           placeholder="Blank = inherit PWA App Icon"
                           class="studio-input flex-1 min-w-0 px-2.5 py-1.5 font-mono text-xs">
                    <button type="button" onclick="document.getElementById('brand_favicon_url').value=''" class="px-2.5 py-1 text-[11px] font-bold border border-ink rounded-lg bg-white hover:bg-gray-100">Clear</button>
                </div>
                <input type="file" name="favicon_file" accept="image/png,image/x-icon,image/jpeg,image/webp"
                       class="block w-full text-[11px] text-gray-600 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border file:border-ink file:text-xs file:font-bold file:bg-pop-yellow/50 hover:file:bg-pop-yellow cursor-pointer">
            </div>
        </div>
    </div>

    <!-- SECTION: Canvas Palette, Brush Gauge, Feature Toggles & Lobby Chips -->
    <div class="customize-section grid grid-cols-1 lg:grid-cols-2 gap-6" data-section="canvas">
        <!-- Palette Builder -->
        <div class="studio-card p-5 space-y-4">
            <div class="flex items-center justify-between border-b border-gray-200 pb-3">
                <div>
                    <h2 class="text-base font-bold">Canvas Drawing Color Palette</h2>
                    <p class="text-xs text-gray-500 font-medium">Reorder, add, remove, or load a full curated swatch strip (up to 24 colors).</p>
                </div>
                <span id="palette-count-badge" class="font-mono text-[11px] font-bold px-2 py-0.5 rounded bg-gray-100 border border-ink">{{ count($palette_colors) }}/24</span>
            </div>

            <div class="flex flex-wrap items-center gap-1.5">
                <span class="text-[11px] font-bold text-gray-500 mr-1">Packs:</span>
                <button type="button" onclick="applyPalettePack('classic')" class="px-2.5 py-1 rounded-lg border border-ink bg-paper hover:bg-pop-yellow text-[11px] font-bold">Classic 14</button>
                <button type="button" onclick="applyPalettePack('pastel')" class="px-2.5 py-1 rounded-lg border border-ink bg-paper hover:bg-pop-green text-[11px] font-bold">Pastel 12</button>
                <button type="button" onclick="applyPalettePack('neon')" class="px-2.5 py-1 rounded-lg border border-ink bg-paper hover:bg-pop-pink text-[11px] font-bold">Neon Pop</button>
                <button type="button" onclick="applyPalettePack('sketch')" class="px-2.5 py-1 rounded-lg border border-ink bg-paper hover:bg-pop-blue text-[11px] font-bold">Earth &amp; Sketch</button>
            </div>

            <div id="palette-chips" class="flex flex-wrap gap-2 min-h-[54px] bg-paper border border-gray-300 rounded-xl p-3"></div>

            <div class="flex flex-wrap items-center gap-2">
                <input type="color" id="new-swatch-color" value="#10b981" class="w-10 h-10 rounded-lg border-2 border-ink cursor-pointer bg-white p-0.5">
                <button type="button" onclick="addPaletteColor()" class="studio-btn bg-pop-green hover:bg-emerald-300 text-xs font-bold px-3.5 py-2">
                    + Add Swatch
                </button>
                <span class="text-[11px] text-gray-500 font-medium">Use arrows on chips to reorder in toolbar.</span>
            </div>

            <div>
                <label for="game_palette_colors" class="block text-xs font-bold mb-1">Palette Hex List</label>
                <input type="text" id="game_palette_colors" name="game_palette_colors"
                       value="{{ old('game_palette_colors', $settings['game_palette_colors'] ?? '') }}"
                       oninput="renderPaletteChips(); updateThemePreview();"
                       class="studio-input w-full px-3 py-2 font-mono text-xs" required>
            </div>
        </div>

        <!-- Brush Bounds, Canvas Tools Matrix, Reactions & Presets -->
        <div class="studio-card p-5 space-y-4">
            <div class="border-b border-gray-200 pb-3">
                <h2 class="text-base font-bold">Brush Sizes, Toolbar Features &amp; Lobby Chips</h2>
                <p class="text-xs text-gray-500 font-medium">Control slider bounds, toolbar buttons, confetti celebrations, reaction emojis &amp; room chips.</p>
            </div>

            <div class="grid grid-cols-3 gap-3 items-end">
                <div>
                    <label for="game_min_brush_size" class="block text-xs font-bold mb-1">Min Brush (1–15)</label>
                    <input type="number" id="game_min_brush_size" name="game_min_brush_size" min="1" max="15"
                           value="{{ old('game_min_brush_size', $settings['game_min_brush_size'] ?? '1') }}"
                           oninput="updateBrushGauge()"
                           class="studio-input w-full px-3 py-2 font-mono text-sm font-bold">
                </div>
                <div>
                    <label for="game_default_brush_size" class="block text-xs font-bold mb-1">Default (1–40)</label>
                    <input type="number" id="game_default_brush_size" name="game_default_brush_size" min="1" max="40"
                           value="{{ old('game_default_brush_size', $settings['game_default_brush_size'] ?? '5') }}"
                           oninput="updateBrushGauge()"
                           class="studio-input w-full px-3 py-2 font-mono text-sm font-bold">
                </div>
                <div>
                    <label for="game_max_brush_size" class="block text-xs font-bold mb-1">Max Brush (10–80)</label>
                    <input type="number" id="game_max_brush_size" name="game_max_brush_size" min="10" max="80"
                           value="{{ old('game_max_brush_size', $settings['game_max_brush_size'] ?? '40') }}"
                           oninput="updateBrushGauge()"
                           class="studio-input w-full px-3 py-2 font-mono text-sm font-bold">
                </div>
            </div>

            <!-- Live Brush Thickness Gauge -->
            <div class="bg-paper border border-gray-300 rounded-xl px-4 py-2.5 flex items-center justify-around gap-3">
                <div class="flex items-center gap-2 text-xs font-bold">
                    <span class="text-gray-500">Min:</span>
                    <span id="gauge-min-dot" class="rounded-full bg-ink inline-block"></span>
                </div>
                <div class="flex items-center gap-2 text-xs font-bold">
                    <span class="text-gray-500">Default:</span>
                    <span id="gauge-def-dot" class="rounded-full bg-ink inline-block"></span>
                </div>
                <div class="flex items-center gap-2 text-xs font-bold">
                    <span class="text-gray-500">Max:</span>
                    <span id="gauge-max-dot" class="rounded-full bg-ink inline-block"></span>
                </div>
            </div>

            <!-- Drawing & Celebration Feature Matrix -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                @foreach($toolToggles as $tt)
                    <label class="flex items-start gap-2.5 bg-paper border border-gray-300 rounded-xl px-3 py-2.5 cursor-pointer hover:border-ink">
                        <input type="checkbox" id="toggle_{{ $tt['key'] }}" name="{{ $tt['key'] }}" value="1"
                               onchange="updateThemePreview()"
                               {{ old($tt['key'], ($settings[$tt['key']] ?? $tt['default']) === '1') ? 'checked' : '' }}
                               class="w-4 h-4 mt-0.5 accent-ink shrink-0">
                        <div class="min-w-0">
                            <span class="block text-xs font-bold">{{ $tt['label'] }}</span>
                            <span class="block text-[10px] text-gray-500 leading-tight">{{ $tt['desc'] }}</span>
                        </div>
                    </label>
                @endforeach
            </div>

            <!-- Reactions & Room Modal Presets -->
            <div class="space-y-3 pt-1 border-t border-gray-200">
                <div class="flex items-center justify-between gap-2 flex-wrap">
                    <label for="game_reaction_emojis" class="text-xs font-bold">Reaction Emojis (up to 6)</label>
                    <div class="flex items-center gap-1 text-[10px] font-bold">
                        <button type="button" onclick="setReactions('😂,❤️,😮,👏')" class="px-2 py-0.5 rounded border border-ink/40 bg-white hover:bg-pop-yellow">Classic</button>
                        <button type="button" onclick="setReactions('🔥,🎉,🤩,👏,❤️')" class="px-2 py-0.5 rounded border border-ink/40 bg-white hover:bg-pop-pink">Party</button>
                        <button type="button" onclick="setReactions('🎨,🖌️,✨,💯')" class="px-2 py-0.5 rounded border border-ink/40 bg-white hover:bg-pop-blue">Artist</button>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <input type="text" id="game_reaction_emojis" name="game_reaction_emojis"
                           value="{{ old('game_reaction_emojis', $settings['game_reaction_emojis'] ?? '😂,❤️,😮,👏') }}"
                           oninput="renderReactionPills()"
                           class="studio-input flex-1 px-3 py-2 text-sm">
                    <div id="reaction-preview-pills" class="flex items-center gap-1 bg-paper border border-gray-300 rounded-xl px-2.5 py-1.5 text-base"></div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="lobby_round_options" class="block text-xs font-bold mb-1">Room Round Chips (CSV)</label>
                        <input type="text" id="lobby_round_options" name="lobby_round_options"
                               value="{{ old('lobby_round_options', $settings['lobby_round_options'] ?? '2,3,5,8') }}"
                               class="studio-input w-full px-3 py-2 font-mono text-xs font-bold">
                    </div>
                    <div>
                        <label for="lobby_duration_options" class="block text-xs font-bold mb-1">Room Timer Chips (Sec CSV)</label>
                        <input type="text" id="lobby_duration_options" name="lobby_duration_options"
                               value="{{ old('lobby_duration_options', $settings['lobby_duration_options'] ?? '30,60,90,120') }}"
                               class="studio-input w-full px-3 py-2 font-mono text-xs font-bold">
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- SECTION: Advanced Custom CSS Workbench -->
    <div class="customize-section studio-card p-5 space-y-3" data-section="css">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-gray-200 pb-3">
            <div>
                <h2 class="text-base font-bold">Advanced Custom CSS</h2>
                <p class="text-xs text-gray-500 font-medium">Injected cleanly at the end of public Lobby, Game Room, How to Play, Feedback &amp; Custom CMS pages (max 8,000 chars).</p>
            </div>
            <span id="css-char-counter" class="font-mono text-[10px] font-bold px-2.5 py-1 rounded bg-gray-100 border border-ink self-start">0 / 8000</span>
        </div>

        <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
            <span class="font-bold text-gray-500 mr-1">Insert Selector:</span>
            @foreach(['.fun-card', '.btn-pop', '.canvas-wrapper', '.results-card', '.avatar-tile.selected', '.tool-btn'] as $sel)
                <button type="button" onclick="insertCssSnippet('{{ $sel }} {\n    \n}\n')"
                        class="font-mono font-bold px-2 py-0.5 rounded border border-ink/30 bg-paper hover:bg-pop-yellow transition-colors">{{ $sel }}</button>
            @endforeach
        </div>

        <textarea name="custom_css" id="custom_css" rows="6" maxlength="8000"
                  oninput="updateCssCounter()"
                  placeholder="/* Example: .fun-card { transition: transform 0.2s ease; } */"
                  class="studio-input w-full px-3.5 py-2.5 font-mono text-xs leading-relaxed">{{ old('custom_css', $settings['custom_css'] ?? '') }}</textarea>
    </div>

    <div class="flex justify-end">
        <button type="submit" class="studio-btn bg-pop-yellow hover:bg-amber-300 text-sm font-bold px-6 py-2.5">
            Save All Theme &amp; UI Customizations
        </button>
    </div>
</form>

<script>
const THEME_PRESETS = {
    sketchbook: {
        theme_bg_color: '#fdfbf7',
        theme_bg_pattern: 'dots',
        theme_pattern_color: '#cbd5e1',
        theme_pattern_size: '24',
        theme_ink_color: '#1e1e1e',
        theme_card_bg: '#ffffff',
        theme_input_bg: '#f8f9fa',
        theme_avatar_selected_bg: '#b9f6ca',
        game_canvas_bg: '#ffffff',
        theme_accent_yellow: '#ffeb3b',
        theme_accent_blue: '#4fc3f7',
        theme_accent_pink: '#ff80ab',
        theme_accent_green: '#b9f6ca',
        theme_accent_purple: '#ce93d8',
        theme_accent_orange: '#ffb74d',
        theme_font_family: 'Fredoka',
        theme_mono_font: 'JetBrains Mono',
        theme_border_width: '3',
        theme_card_radius: '24',
        theme_btn_radius: '14',
        theme_shadow_depth: '8'
    },
    mint: {
        theme_bg_color: '#f0fdf4',
        theme_bg_pattern: 'dots',
        theme_pattern_color: '#86efac',
        theme_pattern_size: '24',
        theme_ink_color: '#14532d',
        theme_card_bg: '#ffffff',
        theme_input_bg: '#f0fdf4',
        theme_avatar_selected_bg: '#86efac',
        game_canvas_bg: '#ffffff',
        theme_accent_yellow: '#fde047',
        theme_accent_blue: '#7dd3fc',
        theme_accent_pink: '#f9a8d4',
        theme_accent_green: '#86efac',
        theme_accent_purple: '#d8b4fe',
        theme_accent_orange: '#fdba74',
        theme_font_family: 'Nunito',
        theme_mono_font: 'JetBrains Mono',
        theme_border_width: '3',
        theme_card_radius: '26',
        theme_btn_radius: '16',
        theme_shadow_depth: '6'
    },
    arcade: {
        theme_bg_color: '#fefce8',
        theme_bg_pattern: 'grid',
        theme_pattern_color: '#94a3b8',
        theme_pattern_size: '22',
        theme_ink_color: '#18181b',
        theme_card_bg: '#ffffff',
        theme_input_bg: '#f4f4f5',
        theme_avatar_selected_bg: '#fde047',
        game_canvas_bg: '#ffffff',
        theme_accent_yellow: '#facc15',
        theme_accent_blue: '#06b6d4',
        theme_accent_pink: '#ec4899',
        theme_accent_green: '#22c55e',
        theme_accent_purple: '#a855f7',
        theme_accent_orange: '#f97316',
        theme_font_family: 'Space Grotesk',
        theme_mono_font: 'Space Mono',
        theme_border_width: '4',
        theme_card_radius: '12',
        theme_btn_radius: '8',
        theme_shadow_depth: '8'
    },
    blueprint: {
        theme_bg_color: '#eff6ff',
        theme_bg_pattern: 'cross',
        theme_pattern_color: '#60a5fa',
        theme_pattern_size: '24',
        theme_ink_color: '#1e293b',
        theme_card_bg: '#ffffff',
        theme_input_bg: '#f8fafc',
        theme_avatar_selected_bg: '#bfdbfe',
        game_canvas_bg: '#ffffff',
        theme_accent_yellow: '#fef08a',
        theme_accent_blue: '#60a5fa',
        theme_accent_pink: '#fb7185',
        theme_accent_green: '#6ee7b7',
        theme_accent_purple: '#c4b5fd',
        theme_accent_orange: '#fcd34d',
        theme_font_family: 'Plus Jakarta Sans',
        theme_mono_font: 'IBM Plex Mono',
        theme_border_width: '2',
        theme_card_radius: '20',
        theme_btn_radius: '12',
        theme_shadow_depth: '6'
    },
    sunset: {
        theme_bg_color: '#fff7ed',
        theme_bg_pattern: 'diagonal',
        theme_pattern_color: '#fdba74',
        theme_pattern_size: '26',
        theme_ink_color: '#431407',
        theme_card_bg: '#ffffff',
        theme_input_bg: '#fff7ed',
        theme_avatar_selected_bg: '#fed7aa',
        game_canvas_bg: '#fffef9',
        theme_accent_yellow: '#fbbf24',
        theme_accent_blue: '#38bdf8',
        theme_accent_pink: '#fb7185',
        theme_accent_green: '#86efac',
        theme_accent_purple: '#d8b4fe',
        theme_accent_orange: '#fb923c',
        theme_font_family: 'Outfit',
        theme_mono_font: 'Fira Code',
        theme_border_width: '3',
        theme_card_radius: '22',
        theme_btn_radius: '16',
        theme_shadow_depth: '7'
    },
    comic: {
        theme_bg_color: '#faf5ff',
        theme_bg_pattern: 'dots',
        theme_pattern_color: '#c084fc',
        theme_pattern_size: '20',
        theme_ink_color: '#1e1b4b',
        theme_card_bg: '#ffffff',
        theme_input_bg: '#f5f3ff',
        theme_avatar_selected_bg: '#e9d5ff',
        game_canvas_bg: '#ffffff',
        theme_accent_yellow: '#fde047',
        theme_accent_blue: '#38bdf8',
        theme_accent_pink: '#f472b6',
        theme_accent_green: '#4ade80',
        theme_accent_purple: '#c084fc',
        theme_accent_orange: '#fb923c',
        theme_font_family: 'Bricolage Grotesque',
        theme_mono_font: 'Space Mono',
        theme_border_width: '4',
        theme_card_radius: '20',
        theme_btn_radius: '12',
        theme_shadow_depth: '10'
    }
};

const PALETTE_PACKS = {
    classic: '#000000,#64748b,#ef4444,#f97316,#facc15,#84cc16,#22c55e,#06b6d4,#3b82f6,#6366f1,#a855f7,#ec4899,#78350f,#ffffff',
    pastel: '#334155,#94a3b8,#fda4af,#fdba74,#fde047,#bef264,#86efac,#67e8f9,#93c5fd,#c4b5fd,#f0abfc,#ffffff',
    neon: '#0f172a,#ff0055,#ff7b00,#ffee00,#00ff88,#00e1ff,#3b82f6,#9d4edd,#ff4ecd,#ffffff',
    sketch: '#1c1917,#57534e,#a8a29e,#991b1b,#b45309,#65a30d,#0f766e,#1d4ed8,#7e22ce,#f5f5f4,#ffffff'
};

function filterCustomizeSection(key, btn) {
    document.querySelectorAll('.studio-section-tab').forEach(el => {
        el.classList.remove('bg-pop-yellow', 'border-ink', 'text-ink');
        el.classList.add('border-transparent', 'text-gray-600');
    });
    if (btn) {
        btn.classList.add('bg-pop-yellow', 'border-ink', 'text-ink');
        btn.classList.remove('border-transparent', 'text-gray-600');
    }
    document.querySelectorAll('.customize-section').forEach(sec => {
        const show = key === 'all' || sec.dataset.section === key;
        sec.classList.toggle('hidden', !show);
    });
}

function switchPreviewMode(mode, btn) {
    document.querySelectorAll('.preview-mode-btn').forEach(el => {
        el.classList.remove('bg-ink', 'text-white');
        el.classList.add('text-gray-600');
    });
    if (btn) {
        btn.classList.add('bg-ink', 'text-white');
        btn.classList.remove('text-gray-600');
    }
    ['lobby', 'canvas', 'podium'].forEach(m => {
        document.getElementById('preview-pane-' + m)?.classList.toggle('hidden', m !== mode);
    });
}

function applyThemePreset(name) {
    const preset = THEME_PRESETS[name];
    if (!preset) return;
    Object.entries(preset).forEach(([key, value]) => {
        const input = document.getElementById('input_' + key) || document.getElementById(key);
        const picker = document.getElementById('picker_' + key);
        if (input) input.value = value;
        if (picker && /^#[0-9a-fA-F]{6}$/.test(value)) picker.value = value;
    });
    const labels = {
        theme_pattern_size: ['pattern-size-val', 'px'],
        theme_border_width: ['lbl_border', 'px'],
        theme_card_radius: ['lbl_card_radius', 'px'],
        theme_btn_radius: ['lbl_btn_radius', 'px'],
        theme_shadow_depth: ['lbl_shadow', 'px'],
    };
    Object.entries(labels).forEach(([id, [lblId, unit]]) => {
        const el = document.getElementById(id);
        const lbl = document.getElementById(lblId);
        if (el && lbl) lbl.textContent = el.value + unit;
    });
    syncPatternTiles();
    updateThemePreview();
}

function selectPatternTile(val) {
    const sel = document.getElementById('theme_bg_pattern');
    if (sel) sel.value = val;
    syncPatternTiles();
    updateThemePreview();
}

function syncPatternTiles() {
    const cur = valOf('theme_bg_pattern', 'dots');
    document.querySelectorAll('.pattern-tile-btn').forEach(btn => {
        const active = btn.dataset.patternTile === cur;
        btn.classList.toggle('border-ink', active);
        btn.classList.toggle('bg-pop-yellow/35', active);
        btn.classList.toggle('shadow-[2px_2px_0_#1e1e1e]', active);
        btn.classList.toggle('border-gray-300', !active);
        btn.classList.toggle('bg-white', !active);
    });
}

function syncColorText(key, hex) {
    const input = document.getElementById('input_' + key);
    if (input) input.value = hex.toLowerCase();
    updateThemePreview();
}

function syncColorPicker(key, val) {
    const picker = document.getElementById('picker_' + key);
    if (picker && /^#[0-9a-fA-F]{6}$/.test(val.trim())) {
        picker.value = val.trim();
    }
    updateThemePreview();
}

function valOf(id, fallback) {
    const el = document.getElementById(id);
    return el && el.value !== '' ? el.value : fallback;
}

function hexLuminance(hex) {
    const clean = hex.replace('#', '');
    if (clean.length !== 6) return 0;
    const rgb = [0, 2, 4].map(i => {
        const c = parseInt(clean.slice(i, i + 2), 16) / 255;
        return c <= 0.03928 ? c / 12.92 : Math.pow((c + 0.055) / 1.055, 2.4);
    });
    return (0.2126 * rgb[0]) + (0.7152 * rgb[1]) + (0.0722 * rgb[2]);
}

function contrastRatio(hex1, hex2) {
    const l1 = hexLuminance(hex1);
    const l2 = hexLuminance(hex2);
    const hi = Math.max(l1, l2);
    const lo = Math.min(l1, l2);
    return (hi + 0.05) / (lo + 0.05);
}

function updateContrastIndicators(ink, bg, cardBg) {
    const bodyRatio = contrastRatio(ink, bg);
    const cardRatio = contrastRatio(ink, cardBg);
    const minRatio = Math.min(bodyRatio, cardRatio);

    const bodyEl = document.getElementById('contrast-body-score');
    const cardEl = document.getElementById('contrast-card-score');
    const pill = document.getElementById('contrast-status-pill');

    if (bodyEl) bodyEl.textContent = `${bodyRatio.toFixed(1)}:1`;
    if (cardEl) cardEl.textContent = `${cardRatio.toFixed(1)}:1`;
    if (pill) {
        if (minRatio >= 7) {
            pill.textContent = `WCAG AAA (${minRatio.toFixed(1)}:1)`;
            pill.className = 'font-mono text-[11px] font-bold px-2.5 py-1 rounded-lg border border-ink bg-pop-green/60';
        } else if (minRatio >= 4.5) {
            pill.textContent = `WCAG AA (${minRatio.toFixed(1)}:1)`;
            pill.className = 'font-mono text-[11px] font-bold px-2.5 py-1 rounded-lg border border-ink bg-pop-yellow/70';
        } else {
            pill.textContent = `Low Contrast (${minRatio.toFixed(1)}:1)`;
            pill.className = 'font-mono text-[11px] font-bold px-2.5 py-1 rounded-lg border border-ink bg-pop-red/60';
        }
    }
}

function updateThemePreview() {
    const bg = valOf('input_theme_bg_color', '#fdfbf7');
    const cardBg = valOf('input_theme_card_bg', '#ffffff');
    const inputBg = valOf('input_theme_input_bg', '#f8f9fa');
    const avatarSel = valOf('input_theme_avatar_selected_bg', '#b9f6ca');
    const canvasBg = valOf('input_game_canvas_bg', '#ffffff');
    const patColor = valOf('input_theme_pattern_color', '#cbd5e1');
    const patSize = Number(valOf('theme_pattern_size', '24'));
    const ink = valOf('input_theme_ink_color', '#1e1e1e');
    const yellow = valOf('input_theme_accent_yellow', '#ffeb3b');
    const blue = valOf('input_theme_accent_blue', '#4fc3f7');
    const pink = valOf('input_theme_accent_pink', '#ff80ab');
    const purple = valOf('input_theme_accent_purple', '#ce93d8');
    const pattern = valOf('theme_bg_pattern', 'dots');
    const borderW = valOf('theme_border_width', '3');
    const radius = valOf('theme_card_radius', '24');
    const btnRadius = valOf('theme_btn_radius', '14');
    const shadow = valOf('theme_shadow_depth', '8');
    const font = valOf('theme_font_family', 'Fredoka');
    const monoFont = valOf('theme_mono_font', 'JetBrains Mono');

    updateContrastIndicators(ink, bg, cardBg);

    const stage = document.getElementById('theme-preview-stage');
    const card = document.getElementById('theme-preview-card');
    if (stage) {
        stage.style.backgroundColor = bg;
        const half = Math.round(patSize / 2);
        if (pattern === 'dots') {
            stage.style.backgroundImage = `radial-gradient(${patColor} 1.5px, transparent 1.5px), radial-gradient(${patColor} 1.5px, transparent 1.5px)`;
            stage.style.backgroundSize = `${patSize}px ${patSize}px`;
            stage.style.backgroundPosition = `0 0, ${half}px ${half}px`;
        } else if (pattern === 'grid') {
            stage.style.backgroundImage = `linear-gradient(to right, ${patColor}66 1px, transparent 1px), linear-gradient(to bottom, ${patColor}66 1px, transparent 1px)`;
            stage.style.backgroundSize = `${patSize}px ${patSize}px`;
            stage.style.backgroundPosition = '0 0';
        } else if (pattern === 'diagonal') {
            stage.style.backgroundImage = `repeating-linear-gradient(-45deg, ${patColor}55 0 1.5px, transparent 1.5px ${half}px)`;
            stage.style.backgroundSize = `${patSize}px ${patSize}px`;
            stage.style.backgroundPosition = '0 0';
        } else if (pattern === 'cross') {
            stage.style.backgroundImage = `radial-gradient(${patColor} 1.25px, transparent 1.25px), linear-gradient(to right, ${patColor}44 1px, transparent 1px), linear-gradient(to bottom, ${patColor}44 1px, transparent 1px)`;
            stage.style.backgroundSize = `${patSize}px ${patSize}px`;
            stage.style.backgroundPosition = '0 0';
        } else {
            stage.style.backgroundImage = 'none';
        }
    }

    if (card) {
        card.style.backgroundColor = cardBg;
        card.style.color = ink;
        card.style.fontFamily = `'${font}', sans-serif`;
        card.style.border = `${borderW}px solid ${ink}`;
        card.style.borderRadius = `${radius}px`;
        card.style.boxShadow = `${shadow}px ${shadow}px 0px ${ink}`;
    }

    const badge = document.getElementById('preview-badge');
    const pill = document.getElementById('preview-pill');
    const btnP = document.getElementById('preview-btn-primary');
    const btnS = document.getElementById('preview-btn-secondary');
    const avSel = document.getElementById('preview-avatar-sel');
    const inpBox = document.getElementById('preview-input-box');

    if (badge) { badge.style.backgroundColor = pink; badge.style.border = `2px solid ${ink}`; }
    if (pill) { pill.style.backgroundColor = purple; pill.style.border = `2px solid ${ink}`; pill.style.fontFamily = `'${monoFont}', monospace`; }
    if (avSel) { avSel.style.backgroundColor = avatarSel; avSel.style.border = `2px solid ${ink}`; }
    if (inpBox) { inpBox.style.backgroundColor = inputBg; inpBox.style.border = `2px solid ${ink}`; }
    if (btnP) { btnP.style.backgroundColor = yellow; btnP.style.border = `2px solid ${ink}`; btnP.style.borderRadius = `${btnRadius}px`; btnP.style.boxShadow = `2px 2px 0px ${ink}`; }
    if (btnS) { btnS.style.backgroundColor = blue; btnS.style.border = `2px solid ${ink}`; btnS.style.borderRadius = `${btnRadius}px`; btnS.style.boxShadow = `2px 2px 0px ${ink}`; }

    // Font specimen box
    const specTitle = document.getElementById('font-specimen-title');
    const specMono = document.getElementById('font-specimen-mono');
    if (specTitle) specTitle.style.fontFamily = `'${font}', sans-serif`;
    if (specMono) specMono.style.fontFamily = `'${monoFont}', monospace`;

    // Canvas preview
    const cSurf = document.getElementById('preview-canvas-surface');
    if (cSurf) {
        cSurf.style.backgroundColor = canvasBg;
        cSurf.style.color = ink;
        cSurf.style.border = `${borderW}px solid ${ink}`;
        cSurf.style.borderRadius = `${Math.min(20, Number(radius))}px`;
        cSurf.style.boxShadow = `${Math.min(8, Number(shadow))}px ${Math.min(8, Number(shadow))}px 0px ${ink}`;
    }
    const palMini = document.getElementById('preview-palette-mini');
    if (palMini) {
        palMini.innerHTML = getPaletteList().slice(0, 8).map(hex =>
            `<span class="w-4 h-4 rounded-full border border-ink shrink-0" style="background:${hex}"></span>`
        ).join('');
    }
    const toolsMini = document.getElementById('preview-tools-mini');
    if (toolsMini) {
        const activeTools = ['Pen'];
        if (document.getElementById('toggle_game_enable_eraser')?.checked) activeTools.push('Erase');
        if (document.getElementById('toggle_game_enable_fill')?.checked) activeTools.push('Fill');
        if (document.getElementById('toggle_game_enable_shapes')?.checked) activeTools.push('Shapes');
        if (document.getElementById('toggle_game_enable_undo')?.checked) activeTools.push('Undo');
        toolsMini.innerHTML = activeTools.map(t => `<span class="px-1.5 py-0.5 rounded bg-paper border border-ink/40">${t}</span>`).join('');
    }

    // Podium preview
    const podCard = document.getElementById('preview-podium-card');
    if (podCard) {
        podCard.style.backgroundColor = cardBg;
        podCard.style.color = ink;
        podCard.style.fontFamily = `'${font}', sans-serif`;
        podCard.style.border = `${borderW}px solid ${ink}`;
        podCard.style.borderRadius = `${radius}px`;
        podCard.style.boxShadow = `${shadow}px ${shadow}px 0px ${ink}`;
    }
    const pod1 = document.getElementById('preview-pod-1');
    const pod2 = document.getElementById('preview-pod-2');
    const pod3 = document.getElementById('preview-pod-3');
    if (pod1) { pod1.style.backgroundColor = yellow; pod1.style.borderColor = ink; }
    if (pod2) { pod2.style.backgroundColor = blue + '44'; pod2.style.borderColor = ink; }
    if (pod3) { pod3.style.backgroundColor = pink + '44'; pod3.style.borderColor = ink; }

    updateBrushGauge();
}

function updateBrushGauge() {
    const minV = Math.max(1, Math.min(15, Number(valOf('game_min_brush_size', '1'))));
    const defV = Math.max(minV, Math.min(40, Number(valOf('game_default_brush_size', '5'))));
    const maxV = Math.max(10, Math.min(80, Number(valOf('game_max_brush_size', '40'))));

    const mapPx = v => Math.max(4, Math.min(28, Math.round(4 + (v / 80) * 24)));
    const minEl = document.getElementById('gauge-min-dot');
    const defEl = document.getElementById('gauge-def-dot');
    const maxEl = document.getElementById('gauge-max-dot');

    if (minEl) { const px = mapPx(minV); minEl.style.width = px + 'px'; minEl.style.height = px + 'px'; }
    if (defEl) { const px = mapPx(defV); defEl.style.width = px + 'px'; defEl.style.height = px + 'px'; }
    if (maxEl) { const px = mapPx(maxV); maxEl.style.width = px + 'px'; maxEl.style.height = px + 'px'; }

    const sampleDot = document.getElementById('preview-brush-sample');
    if (sampleDot) {
        const px = mapPx(defV);
        sampleDot.style.width = px + 'px';
        sampleDot.style.height = px + 'px';
        sampleDot.style.backgroundColor = valOf('input_theme_ink_color', '#1e1e1e');
    }
}

function getPaletteList() {
    const raw = valOf('game_palette_colors', '');
    return raw.split(/[\s,]+/)
        .map(s => s.trim().toLowerCase())
        .filter((s, idx, arr) => /^#[0-9a-f]{6}$/.test(s) && arr.indexOf(s) === idx)
        .slice(0, 24);
}

function renderPaletteChips() {
    const container = document.getElementById('palette-chips');
    const badge = document.getElementById('palette-count-badge');
    if (!container) return;

    const colors = getPaletteList();
    if (badge) badge.textContent = `${colors.length}/24`;

    container.innerHTML = '';
    colors.forEach((hex, idx) => {
        const chip = document.createElement('div');
        chip.className = 'inline-flex items-center gap-1 px-2 py-1 rounded-lg border-2 border-ink bg-white shadow-[2px_2px_0_#1e1e1e]';
        chip.innerHTML = `
            <span class="w-4 h-4 rounded-full border border-ink shrink-0" style="background:${hex}"></span>
            <span class="font-mono text-[11px] font-bold">${hex}</span>
            ${idx > 0 ? `<button type="button" onclick="movePaletteColor(${idx}, -1)" class="text-[11px] font-black text-gray-400 hover:text-ink px-0.5" title="Move left">&lsaquo;</button>` : ''}
            ${idx < colors.length - 1 ? `<button type="button" onclick="movePaletteColor(${idx}, 1)" class="text-[11px] font-black text-gray-400 hover:text-ink px-0.5" title="Move right">&rsaquo;</button>` : ''}
            ${colors.length > 2 ? `<button type="button" onclick="removePaletteColor(${idx})" class="text-xs font-black text-gray-500 hover:text-red-600 px-0.5" title="Remove">&times;</button>` : ''}
        `;
        container.appendChild(chip);
    });
}

function applyPalettePack(packName) {
    const csv = PALETTE_PACKS[packName];
    const input = document.getElementById('game_palette_colors');
    if (!csv || !input) return;
    input.value = csv;
    renderPaletteChips();
    updateThemePreview();
}

function addPaletteColor() {
    const input = document.getElementById('game_palette_colors');
    const picker = document.getElementById('new-swatch-color');
    if (!input || !picker) return;
    const colors = getPaletteList();
    const hex = picker.value.toLowerCase();
    if (!colors.includes(hex) && colors.length < 24) {
        colors.push(hex);
        input.value = colors.join(',');
        renderPaletteChips();
        updateThemePreview();
    }
}

function movePaletteColor(index, dir) {
    const input = document.getElementById('game_palette_colors');
    if (!input) return;
    const colors = getPaletteList();
    const next = index + dir;
    if (next < 0 || next >= colors.length) return;
    const tmp = colors[index];
    colors[index] = colors[next];
    colors[next] = tmp;
    input.value = colors.join(',');
    renderPaletteChips();
    updateThemePreview();
}

function removePaletteColor(index) {
    const input = document.getElementById('game_palette_colors');
    if (!input) return;
    const colors = getPaletteList();
    if (colors.length <= 2) return;
    colors.splice(index, 1);
    input.value = colors.join(',');
    renderPaletteChips();
    updateThemePreview();
}

function setReactions(csv) {
    const el = document.getElementById('game_reaction_emojis');
    if (el) {
        el.value = csv;
        renderReactionPills();
    }
}

function renderReactionPills() {
    const container = document.getElementById('reaction-preview-pills');
    const raw = valOf('game_reaction_emojis', '');
    if (!container) return;
    const parts = raw.split(',').map(s => s.trim()).filter(Boolean).slice(0, 6);
    container.innerHTML = parts.length
        ? parts.map(e => `<span class="px-1">${e}</span>`).join('')
        : '<span class="text-xs text-gray-400">None</span>';
}

function insertCssSnippet(snippet) {
    const ta = document.getElementById('custom_css');
    if (!ta) return;
    const sep = ta.value.trim() === '' ? '' : '\n';
    ta.value = ta.value + sep + snippet;
    updateCssCounter();
    ta.focus();
}

function updateCssCounter() {
    const ta = document.getElementById('custom_css');
    const counter = document.getElementById('css-char-counter');
    if (ta && counter) {
        counter.textContent = `${ta.value.length} / 8000`;
    }
}

function exportThemeJson() {
    const form = document.getElementById('customize-form');
    if (!form) return;
    const data = {};
    form.querySelectorAll('input[name], select[name], textarea[name]').forEach(el => {
        if (!el.name || el.name.startsWith('_') || el.type === 'file') return;
        data[el.name] = el.type === 'checkbox' ? (el.checked ? '1' : '0') : el.value;
    });
    const blob = new Blob([JSON.stringify(data, null, 2)], { type: 'application/json' });
    const a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = 'drawguess-theme.json';
    a.click();
    URL.revokeObjectURL(a.href);
}

function importThemeJson(fileInput) {
    const file = fileInput.files?.[0];
    if (!file) return;
    const reader = new FileReader();
    reader.onload = () => {
        try {
            const parsed = JSON.parse(String(reader.result || '{}'));
            Object.entries(parsed).forEach(([key, val]) => {
                const el = document.querySelector(`[name="${key}"]`);
                if (!el || el.type === 'file' || key.startsWith('_')) return;
                if (el.type === 'checkbox') {
                    el.checked = val === '1' || val === true || val === 1;
                } else {
                    el.value = String(val);
                    const picker = document.getElementById('picker_' + key);
                    if (picker && /^#[0-9a-fA-F]{6}$/.test(String(val))) picker.value = String(val);
                }
            });
            syncPatternTiles();
            renderPaletteChips();
            renderReactionPills();
            updateCssCounter();
            updateThemePreview();
        } catch (e) {
            if (typeof dgAlert === 'function') dgAlert('Invalid theme JSON file.', { title: 'Import Error', icon: 'warn' });
        } finally {
            fileInput.value = '';
        }
    };
    reader.readAsText(file);
}

document.addEventListener('DOMContentLoaded', () => {
    syncPatternTiles();
    renderPaletteChips();
    renderReactionPills();
    updateCssCounter();
    updateThemePreview();
});
</script>
@endsection
