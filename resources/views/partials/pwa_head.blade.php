@php
    $pwaSettings = $settings ?? \App\Models\Setting::cached();
    $pwaEnabled = ($pwaSettings['pwa_enabled'] ?? '1') === '1';
    $pwaAppName = (string) ($pwaSettings['pwa_app_name'] ?? 'Draw & Guess Royale');
    $pwaShortName = (string) ($pwaSettings['pwa_short_name'] ?? 'DrawGuess');
    $pwaTheme = (string) ($pwaSettings['pwa_theme_color'] ?? '#ffeb3b');
    $pwaBg = (string) ($pwaSettings['pwa_background_color'] ?? '#fdfbf7');
    $pwaV = (string) ($pwaSettings['pwa_icon_version'] ?? '1');

    $pwaAsset = static function (string $file, string $fallback = 'assets/pwa/icon-512.png') use ($pwaV): string {
        $rel = 'assets/pwa/'.$file;
        $chosen = \Illuminate\Support\Facades\File::exists(public_path($rel)) ? $rel : $fallback;

        return asset($chosen).'?v='.$pwaV;
    };
    $pwaConfigPayload = [
        'enabled' => $pwaEnabled,
        'showPrompt' => $pwaEnabled && (($pwaSettings['cms_show_pwa_prompt'] ?? '1') === '1'),
        'iconVersion' => $pwaV,
        'manifestUrl' => route('pwa.manifest'),
    ];
@endphp

<meta name="theme-color" content="{{ $pwaTheme }}">
<meta name="application-name" content="{{ $pwaAppName }}">
<meta name="msapplication-TileColor" content="{{ $pwaBg }}">
<meta name="msapplication-TileImage" content="{{ $pwaAsset('icon-144x144.png', 'assets/pwa/icon-192.png') }}">

<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<meta name="apple-mobile-web-app-title" content="{{ $pwaShortName }}">

<link rel="icon" type="image/png" sizes="16x16" href="{{ $pwaAsset('favicon-16x16.png', 'assets/pwa/favicon.png') }}">
<link rel="icon" type="image/png" sizes="32x32" href="{{ $pwaAsset('favicon-32x32.png', 'assets/pwa/favicon.png') }}">
<link rel="icon" type="image/png" sizes="48x48" href="{{ $pwaAsset('favicon-48x48.png', 'assets/pwa/favicon.png') }}">
<link rel="icon" type="image/png" sizes="96x96" href="{{ $pwaAsset('icon-96x96.png', 'assets/pwa/icon-192.png') }}">
<link rel="icon" type="image/png" sizes="192x192" href="{{ $pwaAsset('icon-192x192.png', 'assets/pwa/icon-192.png') }}">
<link rel="shortcut icon" href="{{ $pwaAsset('favicon.png', 'assets/pwa/favicon.png') }}" type="image/png">
@if(\Illuminate\Support\Facades\File::exists(public_path('favicon.ico')) && \Illuminate\Support\Facades\File::size(public_path('favicon.ico')) > 0)
    <link rel="alternate icon" href="{{ asset('favicon.ico') }}?v={{ $pwaV }}">
@endif

<link rel="apple-touch-icon" href="{{ $pwaAsset('apple-touch-icon.png', 'assets/pwa/icon-192.png') }}">
<link rel="apple-touch-icon" sizes="152x152" href="{{ $pwaAsset('icon-152x152.png', 'assets/pwa/icon-192.png') }}">
<link rel="apple-touch-icon" sizes="180x180" href="{{ $pwaAsset('apple-touch-icon.png', 'assets/pwa/icon-192.png') }}">

@if($pwaEnabled)
    <link rel="manifest" href="{{ route('pwa.manifest', ['v' => $pwaV]) }}">
@endif
<script>
    window.PWA_CONFIG = @json($pwaConfigPayload);
</script>
