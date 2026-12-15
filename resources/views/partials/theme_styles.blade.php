@php
    $themeSettings = $settings ?? \App\Models\Setting::cached();
    $themeBg = (string) ($themeSettings['theme_bg_color'] ?? '#fdfbf7');
    $themeCardBg = (string) ($themeSettings['theme_card_bg'] ?? '#ffffff');
    $themeInputBg = (string) ($themeSettings['theme_input_bg'] ?? '#f8f9fa');
    $themeAvatarSel = (string) ($themeSettings['theme_avatar_selected_bg'] ?? '#b9f6ca');
    $themeInk = (string) ($themeSettings['theme_ink_color'] ?? '#1e1e1e');
    $themePattern = (string) ($themeSettings['theme_bg_pattern'] ?? 'dots');
    $themePatternColor = (string) ($themeSettings['theme_pattern_color'] ?? '#cbd5e1');
    $themePatternSize = max(12, min(48, (int) ($themeSettings['theme_pattern_size'] ?? 24)));
    $themeFont = (string) ($themeSettings['theme_font_family'] ?? 'Fredoka');
    $themeMonoFont = (string) ($themeSettings['theme_mono_font'] ?? 'JetBrains Mono');
    $themeBorderW = max(2, min(5, (int) ($themeSettings['theme_border_width'] ?? 3)));
    $themeRadius = max(8, min(32, (int) ($themeSettings['theme_card_radius'] ?? 24)));
    $themeBtnRadius = max(4, min(24, (int) ($themeSettings['theme_btn_radius'] ?? 14)));
    $themeShadow = max(0, min(12, (int) ($themeSettings['theme_shadow_depth'] ?? 8)));
    $canvasBg = (string) ($themeSettings['game_canvas_bg'] ?? '#ffffff');

    $accentYellow = (string) ($themeSettings['theme_accent_yellow'] ?? '#ffeb3b');
    $accentBlue = (string) ($themeSettings['theme_accent_blue'] ?? '#4fc3f7');
    $accentPink = (string) ($themeSettings['theme_accent_pink'] ?? '#ff80ab');
    $accentGreen = (string) ($themeSettings['theme_accent_green'] ?? '#b9f6ca');
    $accentPurple = (string) ($themeSettings['theme_accent_purple'] ?? '#ce93d8');
    $accentOrange = (string) ($themeSettings['theme_accent_orange'] ?? '#ffb74d');

    $rawFavicon = trim((string) ($themeSettings['brand_favicon_url'] ?? ''));
    $customFaviconHref = $rawFavicon === ''
        ? ''
        : (preg_match('/^https?:\/\//i', $rawFavicon) ? $rawFavicon : asset(ltrim($rawFavicon, '/')));

    $fontLinks = [
        'Space Grotesk' => 'https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&display=swap',
        'Plus Jakarta Sans' => 'https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap',
        'Nunito' => 'https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800;900&display=swap',
        'Comic Neue' => 'https://fonts.googleapis.com/css2?family=Comic+Neue:wght@400;700&display=swap',
        'Poppins' => 'https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap',
        'Outfit' => 'https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap',
        'Bricolage Grotesque' => 'https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@400;600;700;800&display=swap',
    ];
    $monoLinks = [
        'Fira Code' => 'https://fonts.googleapis.com/css2?family=Fira+Code:wght@500;700&display=swap',
        'IBM Plex Mono' => 'https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@500;700&display=swap',
        'Space Mono' => 'https://fonts.googleapis.com/css2?family=Space+Mono:wght@400;700&display=swap',
    ];
    $customCss = str_ireplace('</style', '', trim((string) ($themeSettings['custom_css'] ?? '')));
    $halfPat = (int) round($themePatternSize / 2);
@endphp

@if($customFaviconHref !== '')
    <link rel="icon" href="{{ $customFaviconHref }}">
    <link rel="shortcut icon" href="{{ $customFaviconHref }}">
@endif

@if(isset($fontLinks[$themeFont]))
    <link rel="stylesheet" href="{{ $fontLinks[$themeFont] }}">
@endif
@if(isset($monoLinks[$themeMonoFont]))
    <link rel="stylesheet" href="{{ $monoLinks[$themeMonoFont] }}">
@endif

<style id="drawguess-dynamic-theme">
    :root {
        --theme-bg: {{ $themeBg }};
        --theme-card-bg: {{ $themeCardBg }};
        --theme-input-bg: {{ $themeInputBg }};
        --theme-avatar-selected: {{ $themeAvatarSel }};
        --theme-ink: {{ $themeInk }};
        --ink: {{ $themeInk }};
        --theme-pattern-color: {{ $themePatternColor }};
        --theme-pattern-size: {{ $themePatternSize }}px;
        --theme-canvas-bg: {{ $canvasBg }};
        --theme-yellow: {{ $accentYellow }};
        --theme-blue: {{ $accentBlue }};
        --theme-pink: {{ $accentPink }};
        --theme-green: {{ $accentGreen }};
        --theme-purple: {{ $accentPurple }};
        --theme-orange: {{ $accentOrange }};
        --theme-border-w: {{ $themeBorderW }}px;
        --theme-radius: {{ $themeRadius }}px;
        --theme-btn-radius: {{ $themeBtnRadius }}px;
        --theme-shadow: {{ $themeShadow }}px;
        --theme-mono-font: '{{ $themeMonoFont }}';
    }

    body,
    .results-backdrop {
        background-color: var(--theme-bg) !important;
        color: var(--theme-ink) !important;
        font-family: '{{ $themeFont }}', 'Fredoka', sans-serif !important;
        @if($themePattern === 'dots')
            background-image: radial-gradient(var(--theme-pattern-color) 1.5px, transparent 1.5px), radial-gradient(var(--theme-pattern-color) 1.5px, transparent 1.5px) !important;
            background-size: {{ $themePatternSize }}px {{ $themePatternSize }}px !important;
            background-position: 0 0, {{ $halfPat }}px {{ $halfPat }}px !important;
        @elseif($themePattern === 'grid')
            background-image: linear-gradient(to right, color-mix(in srgb, var(--theme-pattern-color) 45%, transparent) 1px, transparent 1px), linear-gradient(to bottom, color-mix(in srgb, var(--theme-pattern-color) 45%, transparent) 1px, transparent 1px) !important;
            background-size: {{ $themePatternSize }}px {{ $themePatternSize }}px !important;
            background-position: 0 0 !important;
        @elseif($themePattern === 'diagonal')
            background-image: repeating-linear-gradient(-45deg, color-mix(in srgb, var(--theme-pattern-color) 32%, transparent) 0 1.5px, transparent 1.5px {{ $halfPat }}px) !important;
            background-size: {{ $themePatternSize }}px {{ $themePatternSize }}px !important;
            background-position: 0 0 !important;
        @elseif($themePattern === 'cross')
            background-image: radial-gradient(var(--theme-pattern-color) 1.25px, transparent 1.25px), linear-gradient(to right, color-mix(in srgb, var(--theme-pattern-color) 28%, transparent) 1px, transparent 1px), linear-gradient(to bottom, color-mix(in srgb, var(--theme-pattern-color) 28%, transparent) 1px, transparent 1px) !important;
            background-size: {{ $themePatternSize }}px {{ $themePatternSize }}px !important;
            background-position: 0 0 !important;
        @else
            background-image: none !important;
        @endif
    }

    .font-mono {
        font-family: var(--theme-mono-font), 'JetBrains Mono', monospace !important;
    }

    .bg-paper { background-color: var(--theme-bg) !important; }
    .bg-ink,
    .fun-card.bg-ink { background-color: var(--theme-ink) !important; }
    .text-ink { color: var(--theme-ink) !important; }
    .border-ink { border-color: var(--theme-ink) !important; }

    .bg-pop-yellow { background-color: var(--theme-yellow) !important; }
    .bg-pop-blue { background-color: var(--theme-blue) !important; }
    .bg-pop-pink { background-color: var(--theme-pink) !important; }
    .bg-pop-green { background-color: var(--theme-green) !important; }
    .bg-pop-purple { background-color: var(--theme-purple) !important; }
    .bg-pop-orange { background-color: var(--theme-orange) !important; }

    .fun-card:not(.bg-ink):not([class*="bg-pop-"]),
    .results-card:not(.bg-ink):not([class*="bg-pop-"]) {
        background: var(--theme-card-bg) !important;
    }

    .fun-card,
    .results-card {
        border: var(--theme-border-w) solid var(--theme-ink) !important;
        border-radius: var(--theme-radius) !important;
        box-shadow: var(--theme-shadow) var(--theme-shadow) 0px var(--theme-ink) !important;
    }

    .fun-input,
    #chat-input,
    #chat-input-mobile {
        background-color: var(--theme-input-bg) !important;
        border-color: var(--theme-ink) !important;
    }

    .btn-pop,
    .neo-btn {
        border-radius: var(--theme-btn-radius) !important;
    }

    .avatar-tile.selected {
        background-color: var(--theme-avatar-selected) !important;
        border-color: var(--theme-ink) !important;
    }

    .canvas-wrapper {
        background-color: var(--theme-canvas-bg) !important;
    }

    .neo-border {
        border: var(--theme-border-w) solid var(--theme-ink) !important;
        box-shadow: calc(var(--theme-shadow) * 0.6) calc(var(--theme-shadow) * 0.6) 0px var(--theme-ink) !important;
    }

    .marker-highlight::before,
    .marker-highlight-results::before {
        background: var(--theme-yellow) !important;
    }

    .tool-btn.active-tool,
    .tab-btn.active {
        background-color: var(--theme-yellow) !important;
        border-color: var(--theme-ink) !important;
    }
</style>

@if($customCss !== '')
<style id="admin-custom-css">
{!! $customCss !!}
</style>
@endif
