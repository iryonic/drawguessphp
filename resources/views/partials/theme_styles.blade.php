@php
    $themeSettings = $settings ?? \App\Models\Setting::cached();
    $themeBg = (string) ($themeSettings['theme_bg_color'] ?? '#fdfbf7');
    $themeCardBg = (string) ($themeSettings['theme_card_bg'] ?? '#ffffff');
    $themeInk = (string) ($themeSettings['theme_ink_color'] ?? '#1e1e1e');
    $themePattern = (string) ($themeSettings['theme_bg_pattern'] ?? 'dots');
    $themeFont = (string) ($themeSettings['theme_font_family'] ?? 'Fredoka');
    $themeBorderW = max(2, min(5, (int) ($themeSettings['theme_border_width'] ?? 3)));
    $themeRadius = max(8, min(32, (int) ($themeSettings['theme_card_radius'] ?? 24)));
    $themeShadow = max(0, min(12, (int) ($themeSettings['theme_shadow_depth'] ?? 8)));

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
    ];
    $customCss = str_ireplace('</style', '', trim((string) ($themeSettings['custom_css'] ?? '')));
@endphp

@if($customFaviconHref !== '')
    <link rel="icon" href="{{ $customFaviconHref }}">
    <link rel="shortcut icon" href="{{ $customFaviconHref }}">
@endif

@if(isset($fontLinks[$themeFont]))
    <link rel="stylesheet" href="{{ $fontLinks[$themeFont] }}">
@endif

<style id="drawguess-dynamic-theme">
    :root {
        --theme-bg: {{ $themeBg }};
        --theme-card-bg: {{ $themeCardBg }};
        --theme-ink: {{ $themeInk }};
        --ink: {{ $themeInk }};
        --theme-yellow: {{ $accentYellow }};
        --theme-blue: {{ $accentBlue }};
        --theme-pink: {{ $accentPink }};
        --theme-green: {{ $accentGreen }};
        --theme-purple: {{ $accentPurple }};
        --theme-orange: {{ $accentOrange }};
        --theme-border-w: {{ $themeBorderW }}px;
        --theme-radius: {{ $themeRadius }}px;
        --theme-shadow: {{ $themeShadow }}px;
    }

    body,
    .results-backdrop {
        background-color: var(--theme-bg) !important;
        color: var(--theme-ink) !important;
        font-family: '{{ $themeFont }}', 'Fredoka', sans-serif !important;
        @if($themePattern === 'dots')
            background-image: radial-gradient(#e5e7eb 1.4px, transparent 1.4px), radial-gradient(#e5e7eb 1.4px, transparent 1.4px) !important;
            background-size: 24px 24px !important;
            background-position: 0 0, 12px 12px !important;
        @elseif($themePattern === 'grid')
            background-image: linear-gradient(to right, rgba(148, 163, 184, 0.22) 1px, transparent 1px), linear-gradient(to bottom, rgba(148, 163, 184, 0.22) 1px, transparent 1px) !important;
            background-size: 24px 24px !important;
            background-position: 0 0 !important;
        @else
            background-image: none !important;
        @endif
    }

    .bg-paper { background-color: var(--theme-bg) !important; }
    .text-ink { color: var(--theme-ink) !important; }
    .border-ink { border-color: var(--theme-ink) !important; }

    .bg-pop-yellow { background-color: var(--theme-yellow) !important; }
    .bg-pop-blue { background-color: var(--theme-blue) !important; }
    .bg-pop-pink { background-color: var(--theme-pink) !important; }
    .bg-pop-green { background-color: var(--theme-green) !important; }
    .bg-pop-purple { background-color: var(--theme-purple) !important; }
    .bg-pop-orange { background-color: var(--theme-orange) !important; }

    .fun-card {
        background: var(--theme-card-bg) !important;
        border: var(--theme-border-w) solid var(--theme-ink) !important;
        border-radius: var(--theme-radius) !important;
        box-shadow: var(--theme-shadow) var(--theme-shadow) 0px var(--theme-ink) !important;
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
