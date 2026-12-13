@extends('admin.layouts.app')

@section('title', 'Theme & Customize')
@section('page_title', 'Theme & Appearance Studio')
@section('page_subtitle', 'Control site colors, typography, borders, branding assets, drawing palette, tools, and lobby presets')

@section('header_actions')
    <div class="flex items-center gap-2">
        <form method="POST" action="{{ route('admin.customize.reset') }}" data-confirm="Restore all theme colors, palette swatches, brush defaults, and custom CSS to factory defaults?">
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

<form id="customize-form" method="POST" action="{{ route('admin.customize.update') }}" enctype="multipart/form-data" class="space-y-6">
    @csrf
    @method('PUT')

    <!-- 1-Click Presets & Live Mini Preview -->
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
        <div class="xl:col-span-8 studio-card p-5 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold">1-Click Theme Presets</h2>
                    <p class="text-xs text-gray-500 font-medium">Apply a curated color, pattern, and geometry starter theme, then fine-tune below.</p>
                </div>
                <span class="font-mono text-[10px] font-bold uppercase px-2 py-0.5 rounded bg-pop-blue/30 border border-ink self-start">Instant Preview</span>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                <button type="button" onclick="applyThemePreset('sketchbook')" class="studio-btn bg-[#fdfbf7] p-3 text-left group">
                    <div class="flex items-center gap-1.5 mb-2">
                        <span class="w-4 h-4 rounded-full border border-ink bg-[#ffeb3b]"></span>
                        <span class="w-4 h-4 rounded-full border border-ink bg-[#4fc3f7]"></span>
                        <span class="w-4 h-4 rounded-full border border-ink bg-[#ff80ab]"></span>
                    </div>
                    <div class="text-xs font-bold">Sketchbook</div>
                    <div class="text-[10px] text-gray-500 font-medium">Classic Dots &bull; Fredoka</div>
                </button>

                <button type="button" onclick="applyThemePreset('mint')" class="studio-btn bg-[#f0fdf4] p-3 text-left group">
                    <div class="flex items-center gap-1.5 mb-2">
                        <span class="w-4 h-4 rounded-full border border-ink bg-[#fde047]"></span>
                        <span class="w-4 h-4 rounded-full border border-ink bg-[#86efac]"></span>
                        <span class="w-4 h-4 rounded-full border border-ink bg-[#7dd3fc]"></span>
                    </div>
                    <div class="text-xs font-bold">Mint Pastel</div>
                    <div class="text-[10px] text-gray-500 font-medium">Soft Dots &bull; Nunito</div>
                </button>

                <button type="button" onclick="applyThemePreset('arcade')" class="studio-btn bg-[#fefce8] p-3 text-left group">
                    <div class="flex items-center gap-1.5 mb-2">
                        <span class="w-4 h-4 rounded-full border border-ink bg-[#facc15]"></span>
                        <span class="w-4 h-4 rounded-full border border-ink bg-[#06b6d4]"></span>
                        <span class="w-4 h-4 rounded-full border border-ink bg-[#ec4899]"></span>
                    </div>
                    <div class="text-xs font-bold">Retro Arcade</div>
                    <div class="text-[10px] text-gray-500 font-medium">Sharp Grid &bull; Space Grotesk</div>
                </button>

                <button type="button" onclick="applyThemePreset('blueprint')" class="studio-btn bg-[#eff6ff] p-3 text-left group">
                    <div class="flex items-center gap-1.5 mb-2">
                        <span class="w-4 h-4 rounded-full border border-ink bg-[#fef08a]"></span>
                        <span class="w-4 h-4 rounded-full border border-ink bg-[#60a5fa]"></span>
                        <span class="w-4 h-4 rounded-full border border-ink bg-[#fb7185]"></span>
                    </div>
                    <div class="text-xs font-bold">Sky Blueprint</div>
                    <div class="text-[10px] text-gray-500 font-medium">Grid &bull; Jakarta Sans</div>
                </button>
            </div>
        </div>

        <!-- Live Mini Surface Preview -->
        <div class="xl:col-span-4 studio-card p-4 space-y-2.5">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-gray-500">Live Surface Preview</span>
                <span class="font-mono text-[10px] font-bold text-emerald-700 bg-pop-green px-2 py-0.5 rounded border border-ink">Dynamic</span>
            </div>
            <div id="theme-preview-stage" class="p-4 rounded-xl border-2 border-dashed border-gray-300 transition-all">
                <div id="theme-preview-card" class="p-4 transition-all">
                    <div class="flex items-center justify-between gap-2 mb-2.5">
                        <span id="preview-badge" class="text-[11px] font-bold px-2.5 py-0.5 rounded-full">Draw &amp; Guess</span>
                        <span id="preview-pill" class="text-[10px] font-mono font-bold px-2 py-0.5 rounded">3 ROUNDS</span>
                    </div>
                    <div id="preview-title" class="text-lg font-black leading-tight mb-2">Draw. Guess. Win!</div>
                    <div class="flex items-center gap-2">
                        <span id="preview-btn-primary" class="text-[11px] font-bold px-3 py-1 rounded-lg">Create Room</span>
                        <span id="preview-btn-secondary" class="text-[11px] font-bold px-3 py-1 rounded-lg">Join</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Colors, Typography & Geometry -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Base & Accent Colors -->
        <div class="studio-card p-5 space-y-4">
            <div class="border-b border-gray-200 pb-3">
                <h2 class="text-base font-bold">Surface &amp; Accent Colors</h2>
                <p class="text-xs text-gray-500 font-medium">Synced CSS variables across Lobby, Game Room, How to Play, Feedback, and CMS pages.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                @php
                    $colorFields = [
                        ['key' => 'theme_bg_color', 'label' => 'Page Background'],
                        ['key' => 'theme_card_bg', 'label' => 'Card Surface'],
                        ['key' => 'theme_ink_color', 'label' => 'Borders & Ink Text'],
                        ['key' => 'theme_accent_yellow', 'label' => 'Accent Yellow (Primary CTA)'],
                        ['key' => 'theme_accent_blue', 'label' => 'Accent Blue (Info / Join)'],
                        ['key' => 'theme_accent_pink', 'label' => 'Accent Pink (Highlight)'],
                        ['key' => 'theme_accent_green', 'label' => 'Accent Green (Success)'],
                        ['key' => 'theme_accent_purple', 'label' => 'Accent Purple (Badges)'],
                        ['key' => 'theme_accent_orange', 'label' => 'Accent Orange (Warm)'],
                    ];
                @endphp

                @foreach($colorFields as $cf)
                    @php $val = old($cf['key'], $settings[$cf['key']] ?? '#ffffff'); @endphp
                    <div class="bg-paper border border-gray-300 rounded-xl p-2.5 flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <label for="input_{{ $cf['key'] }}" class="block text-xs font-bold truncate">{{ $cf['label'] }}</label>
                            <span class="font-mono text-[10px] text-gray-500">{{ $cf['key'] }}</span>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0">
                            <input type="color" id="picker_{{ $cf['key'] }}" value="{{ $val }}"
                                   oninput="syncColorText('{{ $cf['key'] }}', this.value)"
                                   class="w-8 h-8 rounded-lg border-2 border-ink cursor-pointer bg-white p-0.5">
                            <input type="text" id="input_{{ $cf['key'] }}" name="{{ $cf['key'] }}" value="{{ $val }}"
                                   maxlength="7" required
                                   oninput="syncColorPicker('{{ $cf['key'] }}', this.value)"
                                   class="studio-input w-20 px-2 py-1 font-mono text-xs font-bold uppercase">
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Pattern, Typography, Borders & Branding -->
        <div class="space-y-6">
            <div class="studio-card p-5 space-y-4">
                <div class="border-b border-gray-200 pb-3">
                    <h2 class="text-base font-bold">Pattern, Font &amp; Neo-Brutalist Geometry</h2>
                    <p class="text-xs text-gray-500 font-medium">Tune dot/grid backdrop texture, Google Font family, border thickness, and drop shadows.</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="theme_bg_pattern" class="block text-xs font-bold mb-1">Background Pattern</label>
                        <select id="theme_bg_pattern" name="theme_bg_pattern" onchange="updateThemePreview()" class="studio-input w-full px-3 py-2 text-sm font-semibold">
                            @php $pat = old('theme_bg_pattern', $settings['theme_bg_pattern'] ?? 'dots'); @endphp
                            <option value="dots" {{ $pat === 'dots' ? 'selected' : '' }}>Polka Dots (Sketchbook)</option>
                            <option value="grid" {{ $pat === 'grid' ? 'selected' : '' }}>Graph Paper Grid</option>
                            <option value="clean" {{ $pat === 'clean' ? 'selected' : '' }}>Solid Clean (No Pattern)</option>
                        </select>
                    </div>

                    <div>
                        <label for="theme_font_family" class="block text-xs font-bold mb-1">Primary Font Family</label>
                        <select id="theme_font_family" name="theme_font_family" onchange="updateThemePreview()" class="studio-input w-full px-3 py-2 text-sm font-semibold">
                            @php $font = old('theme_font_family', $settings['theme_font_family'] ?? 'Fredoka'); @endphp
                            @foreach(['Fredoka', 'Space Grotesk', 'Plus Jakarta Sans', 'Nunito', 'Comic Neue'] as $f)
                                <option value="{{ $f }}" {{ $font === $f ? 'selected' : '' }}>{{ $f }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-3 gap-3 pt-1">
                    <div>
                        <label for="theme_border_width" class="block text-xs font-bold mb-1">Border (2–5px)</label>
                        <input type="number" id="theme_border_width" name="theme_border_width" min="2" max="5"
                               value="{{ old('theme_border_width', $settings['theme_border_width'] ?? '3') }}"
                               oninput="updateThemePreview()" class="studio-input w-full px-3 py-2 font-mono text-sm font-bold">
                    </div>
                    <div>
                        <label for="theme_card_radius" class="block text-xs font-bold mb-1">Radius (8–32px)</label>
                        <input type="number" id="theme_card_radius" name="theme_card_radius" min="8" max="32"
                               value="{{ old('theme_card_radius', $settings['theme_card_radius'] ?? '24') }}"
                               oninput="updateThemePreview()" class="studio-input w-full px-3 py-2 font-mono text-sm font-bold">
                    </div>
                    <div>
                        <label for="theme_shadow_depth" class="block text-xs font-bold mb-1">Shadow (0–12px)</label>
                        <input type="number" id="theme_shadow_depth" name="theme_shadow_depth" min="0" max="12"
                               value="{{ old('theme_shadow_depth', $settings['theme_shadow_depth'] ?? '8') }}"
                               oninput="updateThemePreview()" class="studio-input w-full px-3 py-2 font-mono text-sm font-bold">
                    </div>
                </div>
            </div>

            <!-- Brand Logo & Favicon -->
            <div class="studio-card p-5 space-y-4">
                <div class="border-b border-gray-200 pb-3">
                    <h2 class="text-base font-bold">Brand Logo &amp; Favicon</h2>
                    <p class="text-xs text-gray-500 font-medium">Upload custom imagery or supply a URL/path (`assets/...` or `https://...`).</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="bg-paper border border-gray-300 rounded-xl p-3 space-y-2">
                        <div class="flex items-center justify-between">
                            <label for="brand_logo_url" class="text-xs font-bold">Header / Lobby Logo</label>
                            @if(!empty($settings['brand_logo_url']))
                                @php
                                    $logoSrc = preg_match('/^https?:\/\//i', $settings['brand_logo_url'])
                                        ? $settings['brand_logo_url']
                                        : asset(ltrim($settings['brand_logo_url'], '/'));
                                @endphp
                                <img src="{{ $logoSrc }}" alt="Brand logo preview" class="h-6 w-auto rounded border border-ink bg-white object-contain px-1">
                            @endif
                        </div>
                        <div class="flex gap-1.5">
                            <input type="text" id="brand_logo_url" name="brand_logo_url"
                                   value="{{ old('brand_logo_url', $settings['brand_logo_url'] ?? '') }}"
                                   placeholder="Leave blank for default text badge"
                                   class="studio-input flex-1 min-w-0 px-2.5 py-1.5 font-mono text-xs">
                            <button type="button" onclick="document.getElementById('brand_logo_url').value=''" class="px-2 py-1 text-[11px] font-bold border border-ink rounded-lg bg-white hover:bg-gray-100">Clear</button>
                        </div>
                        <input type="file" name="logo_file" accept="image/png,image/jpeg,image/webp,image/gif"
                               class="block w-full text-[11px] text-gray-600 file:mr-2 file:py-1 file:px-2.5 file:rounded-lg file:border file:border-ink file:text-xs file:font-bold file:bg-pop-blue/40 hover:file:bg-pop-blue cursor-pointer">
                    </div>

                    <div class="bg-paper border border-gray-300 rounded-xl p-3 space-y-2">
                        <div class="flex items-center justify-between">
                            <label for="brand_favicon_url" class="text-xs font-bold">Custom Favicon</label>
                            @if(!empty($settings['brand_favicon_url']))
                                @php
                                    $favSrc = preg_match('/^https?:\/\//i', $settings['brand_favicon_url'])
                                        ? $settings['brand_favicon_url']
                                        : asset(ltrim($settings['brand_favicon_url'], '/'));
                                @endphp
                                <img src="{{ $favSrc }}" alt="Favicon preview" class="h-6 w-6 rounded border border-ink bg-white object-contain">
                            @endif
                        </div>
                        <div class="flex gap-1.5">
                            <input type="text" id="brand_favicon_url" name="brand_favicon_url"
                                   value="{{ old('brand_favicon_url', $settings['brand_favicon_url'] ?? '') }}"
                                   placeholder="assets/pwa/favicon.png"
                                   class="studio-input flex-1 min-w-0 px-2.5 py-1.5 font-mono text-xs">
                            <button type="button" onclick="document.getElementById('brand_favicon_url').value=''" class="px-2 py-1 text-[11px] font-bold border border-ink rounded-lg bg-white hover:bg-gray-100">Clear</button>
                        </div>
                        <input type="file" name="favicon_file" accept="image/png,image/x-icon,image/jpeg,image/webp"
                               class="block w-full text-[11px] text-gray-600 file:mr-2 file:py-1 file:px-2.5 file:rounded-lg file:border file:border-ink file:text-xs file:font-bold file:bg-pop-yellow/50 hover:file:bg-pop-yellow cursor-pointer">
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Drawing Canvas Palette, Brush Bounds, Reactions & Presets -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Palette Builder -->
        <div class="studio-card p-5 space-y-4">
            <div class="flex items-center justify-between border-b border-gray-200 pb-3">
                <div>
                    <h2 class="text-base font-bold">Canvas Drawing Color Palette</h2>
                    <p class="text-xs text-gray-500 font-medium">Manage up to 24 color swatches shown in the game toolbar.</p>
                </div>
                <span id="palette-count-badge" class="font-mono text-[11px] font-bold px-2 py-0.5 rounded bg-gray-100 border border-ink">{{ count($palette_colors) }}/24</span>
            </div>

            <div id="palette-chips" class="flex flex-wrap gap-2 min-h-[44px] bg-paper border border-gray-300 rounded-xl p-3"></div>

            <div class="flex flex-wrap items-center gap-2">
                <input type="color" id="new-swatch-color" value="#10b981" class="w-10 h-10 rounded-lg border-2 border-ink cursor-pointer bg-white p-0.5">
                <button type="button" onclick="addPaletteColor()" class="studio-btn bg-pop-green hover:bg-emerald-300 text-xs font-bold px-3.5 py-2">
                    + Add Swatch
                </button>
                <span class="text-[11px] text-gray-500 font-medium">Or edit the comma-separated hex list directly:</span>
            </div>

            <div>
                <label for="game_palette_colors" class="block text-xs font-bold mb-1">Palette Hex List</label>
                <input type="text" id="game_palette_colors" name="game_palette_colors"
                       value="{{ old('game_palette_colors', $settings['game_palette_colors'] ?? '') }}"
                       oninput="renderPaletteChips()"
                       class="studio-input w-full px-3 py-2 font-mono text-xs" required>
            </div>
        </div>

        <!-- Brush Bounds, Tools, Reactions & Room Presets -->
        <div class="studio-card p-5 space-y-4">
            <div class="border-b border-gray-200 pb-3">
                <h2 class="text-base font-bold">Tools, Brush Limits, Reactions &amp; Presets</h2>
                <p class="text-xs text-gray-500 font-medium">Toggle drawing tools, cap slider thickness, customize reaction emojis and lobby button chips.</p>
            </div>

            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label for="game_min_brush_size" class="block text-xs font-bold mb-1">Min Brush (1–15)</label>
                    <input type="number" id="game_min_brush_size" name="game_min_brush_size" min="1" max="15"
                           value="{{ old('game_min_brush_size', $settings['game_min_brush_size'] ?? '1') }}"
                           class="studio-input w-full px-3 py-2 font-mono text-sm font-bold">
                </div>
                <div>
                    <label for="game_default_brush_size" class="block text-xs font-bold mb-1">Default (1–40)</label>
                    <input type="number" id="game_default_brush_size" name="game_default_brush_size" min="1" max="40"
                           value="{{ old('game_default_brush_size', $settings['game_default_brush_size'] ?? '5') }}"
                           class="studio-input w-full px-3 py-2 font-mono text-sm font-bold">
                </div>
                <div>
                    <label for="game_max_brush_size" class="block text-xs font-bold mb-1">Max Brush (10–80)</label>
                    <input type="number" id="game_max_brush_size" name="game_max_brush_size" min="10" max="80"
                           value="{{ old('game_max_brush_size', $settings['game_max_brush_size'] ?? '40') }}"
                           class="studio-input w-full px-3 py-2 font-mono text-sm font-bold">
                </div>
            </div>

            <!-- Drawing Tool Feature Toggles -->
            <div class="grid grid-cols-3 gap-2.5 pt-1">
                <label class="flex items-center gap-2 bg-paper border border-gray-300 rounded-xl px-3 py-2.5 cursor-pointer hover:border-ink">
                    <input type="checkbox" name="game_enable_eraser" value="1"
                           {{ old('game_enable_eraser', ($settings['game_enable_eraser'] ?? '1') === '1') ? 'checked' : '' }}
                           class="w-4 h-4 accent-ink">
                    <span class="text-xs font-bold">Eraser Tool</span>
                </label>

                <label class="flex items-center gap-2 bg-paper border border-gray-300 rounded-xl px-3 py-2.5 cursor-pointer hover:border-ink">
                    <input type="checkbox" name="game_enable_fill" value="1"
                           {{ old('game_enable_fill', ($settings['game_enable_fill'] ?? '1') === '1') ? 'checked' : '' }}
                           class="w-4 h-4 accent-ink">
                    <span class="text-xs font-bold">Fill Bucket</span>
                </label>

                <label class="flex items-center gap-2 bg-paper border border-gray-300 rounded-xl px-3 py-2.5 cursor-pointer hover:border-ink">
                    <input type="checkbox" name="game_enable_undo" value="1"
                           {{ old('game_enable_undo', ($settings['game_enable_undo'] ?? '1') === '1') ? 'checked' : '' }}
                           class="w-4 h-4 accent-ink">
                    <span class="text-xs font-bold">Undo Button</span>
                </label>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-1">
                <div>
                    <label for="game_reaction_emojis" class="block text-xs font-bold mb-1">Reaction Emojis (up to 6)</label>
                    <input type="text" id="game_reaction_emojis" name="game_reaction_emojis"
                           value="{{ old('game_reaction_emojis', $settings['game_reaction_emojis'] ?? '😂,❤️,😮,👏') }}"
                           class="studio-input w-full px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="lobby_round_options" class="block text-xs font-bold mb-1">Round Chips (CSV)</label>
                    <input type="text" id="lobby_round_options" name="lobby_round_options"
                           value="{{ old('lobby_round_options', $settings['lobby_round_options'] ?? '2,3,5,8') }}"
                           class="studio-input w-full px-3 py-2 font-mono text-xs font-bold">
                </div>
                <div>
                    <label for="lobby_duration_options" class="block text-xs font-bold mb-1">Timer Chips (Sec CSV)</label>
                    <input type="text" id="lobby_duration_options" name="lobby_duration_options"
                           value="{{ old('lobby_duration_options', $settings['lobby_duration_options'] ?? '30,60,90,120') }}"
                           class="studio-input w-full px-3 py-2 font-mono text-xs font-bold">
                </div>
            </div>
        </div>
    </div>

    <!-- Advanced Custom CSS -->
    <div class="studio-card p-5 space-y-3">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-base font-bold">Advanced Custom CSS</h2>
                <p class="text-xs text-gray-500 font-medium">Injected cleanly at the end of public Lobby, Game Room, How to Play, Feedback, and Custom CMS pages.</p>
            </div>
            <span class="font-mono text-[10px] font-bold px-2 py-0.5 rounded bg-gray-100 border border-ink">Optional</span>
        </div>
        <textarea name="custom_css" id="custom_css" rows="5"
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
        theme_ink_color: '#1e1e1e',
        theme_card_bg: '#ffffff',
        theme_accent_yellow: '#ffeb3b',
        theme_accent_blue: '#4fc3f7',
        theme_accent_pink: '#ff80ab',
        theme_accent_green: '#b9f6ca',
        theme_accent_purple: '#ce93d8',
        theme_accent_orange: '#ffb74d',
        theme_font_family: 'Fredoka',
        theme_border_width: '3',
        theme_card_radius: '24',
        theme_shadow_depth: '8'
    },
    mint: {
        theme_bg_color: '#f0fdf4',
        theme_bg_pattern: 'dots',
        theme_ink_color: '#14532d',
        theme_card_bg: '#ffffff',
        theme_accent_yellow: '#fde047',
        theme_accent_blue: '#7dd3fc',
        theme_accent_pink: '#f9a8d4',
        theme_accent_green: '#86efac',
        theme_accent_purple: '#d8b4fe',
        theme_accent_orange: '#fdba74',
        theme_font_family: 'Nunito',
        theme_border_width: '3',
        theme_card_radius: '26',
        theme_shadow_depth: '6'
    },
    arcade: {
        theme_bg_color: '#fefce8',
        theme_bg_pattern: 'grid',
        theme_ink_color: '#18181b',
        theme_card_bg: '#ffffff',
        theme_accent_yellow: '#facc15',
        theme_accent_blue: '#06b6d4',
        theme_accent_pink: '#ec4899',
        theme_accent_green: '#22c55e',
        theme_accent_purple: '#a855f7',
        theme_accent_orange: '#f97316',
        theme_font_family: 'Space Grotesk',
        theme_border_width: '4',
        theme_card_radius: '12',
        theme_shadow_depth: '8'
    },
    blueprint: {
        theme_bg_color: '#eff6ff',
        theme_bg_pattern: 'grid',
        theme_ink_color: '#1e293b',
        theme_card_bg: '#ffffff',
        theme_accent_yellow: '#fef08a',
        theme_accent_blue: '#60a5fa',
        theme_accent_pink: '#fb7185',
        theme_accent_green: '#6ee7b7',
        theme_accent_purple: '#c4b5fd',
        theme_accent_orange: '#fcd34d',
        theme_font_family: 'Plus Jakarta Sans',
        theme_border_width: '2',
        theme_card_radius: '20',
        theme_shadow_depth: '6'
    }
};

function applyThemePreset(name) {
    const preset = THEME_PRESETS[name];
    if (!preset) return;
    Object.entries(preset).forEach(([key, value]) => {
        const input = document.getElementById('input_' + key) || document.getElementById(key);
        const picker = document.getElementById('picker_' + key);
        if (input) input.value = value;
        if (picker && /^#[0-9a-fA-F]{6}$/.test(value)) picker.value = value;
    });
    updateThemePreview();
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
    return el && el.value ? el.value : fallback;
}

function updateThemePreview() {
    const bg = valOf('input_theme_bg_color', '#fdfbf7');
    const cardBg = valOf('input_theme_card_bg', '#ffffff');
    const ink = valOf('input_theme_ink_color', '#1e1e1e');
    const yellow = valOf('input_theme_accent_yellow', '#ffeb3b');
    const blue = valOf('input_theme_accent_blue', '#4fc3f7');
    const pink = valOf('input_theme_accent_pink', '#ff80ab');
    const purple = valOf('input_theme_accent_purple', '#ce93d8');
    const pattern = valOf('theme_bg_pattern', 'dots');
    const borderW = valOf('theme_border_width', '3');
    const radius = valOf('theme_card_radius', '24');
    const shadow = valOf('theme_shadow_depth', '8');
    const font = valOf('theme_font_family', 'Fredoka');

    const stage = document.getElementById('theme-preview-stage');
    const card = document.getElementById('theme-preview-card');
    if (!stage || !card) return;

    stage.style.backgroundColor = bg;
    if (pattern === 'dots') {
        stage.style.backgroundImage = 'radial-gradient(#cbd5e1 1.5px, transparent 1.5px)';
        stage.style.backgroundSize = '18px 18px';
    } else if (pattern === 'grid') {
        stage.style.backgroundImage = 'linear-gradient(to right, rgba(148,163,184,0.22) 1px, transparent 1px), linear-gradient(to bottom, rgba(148,163,184,0.22) 1px, transparent 1px)';
        stage.style.backgroundSize = '18px 18px';
    } else {
        stage.style.backgroundImage = 'none';
    }

    card.style.backgroundColor = cardBg;
    card.style.color = ink;
    card.style.fontFamily = `'${font}', sans-serif`;
    card.style.border = `${borderW}px solid ${ink}`;
    card.style.borderRadius = `${radius}px`;
    card.style.boxShadow = `${shadow}px ${shadow}px 0px ${ink}`;

    const badge = document.getElementById('preview-badge');
    const pill = document.getElementById('preview-pill');
    const btnP = document.getElementById('preview-btn-primary');
    const btnS = document.getElementById('preview-btn-secondary');

    if (badge) { badge.style.backgroundColor = pink; badge.style.border = `2px solid ${ink}`; }
    if (pill) { pill.style.backgroundColor = purple; pill.style.border = `2px solid ${ink}`; }
    if (btnP) { btnP.style.backgroundColor = yellow; btnP.style.border = `2px solid ${ink}`; btnP.style.boxShadow = `2px 2px 0px ${ink}`; }
    if (btnS) { btnS.style.backgroundColor = blue; btnS.style.border = `2px solid ${ink}`; btnS.style.boxShadow = `2px 2px 0px ${ink}`; }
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
        chip.className = 'inline-flex items-center gap-1.5 px-2 py-1 rounded-lg border-2 border-ink bg-white shadow-[2px_2px_0_#1e1e1e]';
        chip.innerHTML = `
            <span class="w-4 h-4 rounded-full border border-ink shrink-0" style="background:${hex}"></span>
            <span class="font-mono text-[11px] font-bold">${hex}</span>
            ${colors.length > 2 ? `<button type="button" onclick="removePaletteColor(${idx})" class="text-xs font-black text-gray-500 hover:text-red-600 px-0.5" title="Remove">&times;</button>` : ''}
        `;
        container.appendChild(chip);
    });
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
    }
}

function removePaletteColor(index) {
    const input = document.getElementById('game_palette_colors');
    if (!input) return;
    const colors = getPaletteList();
    if (colors.length <= 2) return;
    colors.splice(index, 1);
    input.value = colors.join(',');
    renderPaletteChips();
}

document.addEventListener('DOMContentLoaded', () => {
    updateThemePreview();
    renderPaletteChips();
});
</script>
@endsection
