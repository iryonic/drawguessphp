<?php

namespace App\Services;

use App\Models\Setting;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use RuntimeException;

class PwaIconService
{
    /**
     * Responsive cross-OS icon specifications generated from the uploaded master icon.
     *
     * @var array<string, array{size: int, opaque: bool, maskable: bool, purpose: string, label: string, os: string}>
     */
    public const array ICON_SPECS = [
        'favicon-16x16.png' => ['size' => 16, 'opaque' => false, 'maskable' => false, 'purpose' => 'any', 'label' => 'Browser Tab 16×16', 'os' => 'Windows / macOS / Linux'],
        'favicon-32x32.png' => ['size' => 32, 'opaque' => false, 'maskable' => false, 'purpose' => 'any', 'label' => 'Retina Tab 32×32', 'os' => 'All Desktop Browsers'],
        'favicon-48x48.png' => ['size' => 48, 'opaque' => false, 'maskable' => false, 'purpose' => 'any', 'label' => 'Shortcut 48×48', 'os' => 'Windows / Android'],
        'favicon.png' => ['size' => 64, 'opaque' => false, 'maskable' => false, 'purpose' => 'any', 'label' => 'Favicon Fallback 64×64', 'os' => 'Legacy Browsers'],
        'icon-72x72.png' => ['size' => 72, 'opaque' => false, 'maskable' => false, 'purpose' => 'any', 'label' => 'Android ldpi 72×72', 'os' => 'Android / Legacy iOS'],
        'icon-96x96.png' => ['size' => 96, 'opaque' => false, 'maskable' => false, 'purpose' => 'any', 'label' => 'Android mdpi 96×96', 'os' => 'Android / Google TV'],
        'icon-128x128.png' => ['size' => 128, 'opaque' => false, 'maskable' => false, 'purpose' => 'any', 'label' => 'Desktop Dock 128×128', 'os' => 'ChromeOS / Linux / macOS'],
        'icon-144x144.png' => ['size' => 144, 'opaque' => true, 'maskable' => false, 'purpose' => 'any', 'label' => 'Windows Start Tile 144×144', 'os' => 'Windows 10 / 11 Edge'],
        'icon-152x152.png' => ['size' => 152, 'opaque' => true, 'maskable' => false, 'purpose' => 'apple-touch', 'label' => 'iPad Retina 152×152', 'os' => 'iPadOS Safari'],
        'apple-touch-icon.png' => ['size' => 180, 'opaque' => true, 'maskable' => false, 'purpose' => 'apple-touch', 'label' => 'iOS Home Screen 180×180', 'os' => 'iOS / macOS Safari'],
        'icon-192x192.png' => ['size' => 192, 'opaque' => false, 'maskable' => false, 'purpose' => 'any', 'label' => 'Android Launcher 192×192', 'os' => 'Android Chrome'],
        'icon-192.png' => ['size' => 192, 'opaque' => false, 'maskable' => false, 'purpose' => 'any', 'label' => 'Compat Icon 192×192', 'os' => 'Legacy Manifest'],
        'icon-256x256.png' => ['size' => 256, 'opaque' => false, 'maskable' => false, 'purpose' => 'any', 'label' => 'Windows Desktop 256×256', 'os' => 'Windows / macOS Dock'],
        'icon-384x384.png' => ['size' => 384, 'opaque' => false, 'maskable' => false, 'purpose' => 'any', 'label' => 'Splash Medium 384×384', 'os' => 'Android / ChromeOS'],
        'icon-512x512.png' => ['size' => 512, 'opaque' => false, 'maskable' => false, 'purpose' => 'any', 'label' => 'PWA Splash 512×512', 'os' => 'All OS Installers'],
        'icon-512.png' => ['size' => 512, 'opaque' => false, 'maskable' => false, 'purpose' => 'any', 'label' => 'Compat Icon 512×512', 'os' => 'Legacy Manifest'],
        'maskable-192x192.png' => ['size' => 192, 'opaque' => true, 'maskable' => true, 'purpose' => 'maskable', 'label' => 'Adaptive Maskable 192×192', 'os' => 'Android 8+ / Launcher'],
        'maskable-512x512.png' => ['size' => 512, 'opaque' => true, 'maskable' => true, 'purpose' => 'maskable', 'label' => 'Adaptive Maskable 512×512', 'os' => 'Android / Desktop PWA'],
    ];

    public function storeAndGenerate(UploadedFile $file, string $bgHex = '#fdfbf7', int $paddingPct = 14): string
    {
        if (! function_exists('imagecreatefromstring') || ! function_exists('imagecreatetruecolor')) {
            throw new RuntimeException('PHP GD extension is required for responsive app icon generation.');
        }

        $bytes = File::get($file->getRealPath());
        $src = @imagecreatefromstring($bytes);
        if (! $src instanceof GdImage) {
            throw new RuntimeException('Uploaded image could not be decoded. Please upload a valid PNG, JPG, or WebP.');
        }

        $targetDir = public_path('assets/pwa');
        File::ensureDirectoryExists($targetDir);

        // Center-crop to crisp square master capped cleanly at 1024x1024
        $masterPath = $targetDir.'/master.png';
        $origW = imagesx($src);
        $origH = imagesy($src);
        $cropSide = max(1, min($origW, $origH));
        $srcX = (int) floor(($origW - $cropSide) / 2);
        $srcY = (int) floor(($origH - $cropSide) / 2);
        $masterSide = min(1024, max(512, $cropSide));

        $master = $this->createTransparentCanvas($masterSide);
        imagecopyresampled($master, $src, 0, 0, $srcX, $srcY, $masterSide, $masterSide, $cropSide, $cropSide);
        imagepng($master, $masterPath, 6);
        unset($master, $src);

        $this->generateAllFromSource($masterPath, $bgHex, $paddingPct);

        return 'assets/pwa/master.png';
    }

    public function generateAllFromSource(string $sourcePath, string $bgHex = '#fdfbf7', int $paddingPct = 14): void
    {
        if (! File::exists($sourcePath)) {
            throw new RuntimeException('Source PWA icon file does not exist.');
        }

        if (! function_exists('imagecreatefromstring') || ! function_exists('imagecreatetruecolor')) {
            throw new RuntimeException('PHP GD extension is required for responsive app icon generation.');
        }

        $src = @imagecreatefromstring(File::get($sourcePath));
        if (! $src instanceof GdImage) {
            throw new RuntimeException('Unable to read existing master icon for resampling.');
        }

        $targetDir = public_path('assets/pwa');
        File::ensureDirectoryExists($targetDir);

        $origW = imagesx($src);
        $origH = imagesy($src);
        $cropSide = max(1, min($origW, $origH));
        $srcX = (int) floor(($origW - $cropSide) / 2);
        $srcY = (int) floor(($origH - $cropSide) / 2);

        [$bgR, $bgG, $bgB] = $this->hexToRgb($bgHex);
        $pad = max(0, min(25, $paddingPct));

        foreach (self::ICON_SPECS as $filename => $spec) {
            $size = $spec['size'];

            if ($spec['opaque']) {
                $canvas = imagecreatetruecolor($size, $size);
                imagealphablending($canvas, true);
                imagesavealpha($canvas, true);
                $fill = imagecolorallocate($canvas, $bgR, $bgG, $bgB);
                imagefilledrectangle($canvas, 0, 0, $size, $size, $fill);
            } else {
                $canvas = $this->createTransparentCanvas($size);
            }

            if ($spec['maskable']) {
                $inner = max(8, (int) round($size * (100 - ($pad * 2)) / 100));
                $offset = (int) floor(($size - $inner) / 2);
                imagecopyresampled($canvas, $src, $offset, $offset, $srcX, $srcY, $inner, $inner, $cropSide, $cropSide);
            } else {
                imagecopyresampled($canvas, $src, 0, 0, $srcX, $srcY, $size, $size, $cropSide, $cropSide);
            }

            imagepng($canvas, $targetDir.'/'.$filename, 6);
            unset($canvas);
        }

        unset($src);

        $this->writeIcoFile($targetDir);
    }

    /**
     * Write a multi-size PNG-encoded favicon.ico to public/favicon.ico for desktop OS shortcuts and browsers.
     */
    private function writeIcoFile(string $targetDir): void
    {
        $files = [
            16 => 'favicon-16x16.png',
            32 => 'favicon-32x32.png',
            48 => 'favicon-48x48.png',
            256 => 'icon-256x256.png',
        ];
        $entries = [];
        foreach ($files as $size => $file) {
            $pngPath = $targetDir.'/'.$file;
            if (! File::exists($pngPath)) {
                continue;
            }
            $bytes = File::get($pngPath);
            if ($bytes !== '') {
                $entries[] = ['size' => $size, 'data' => $bytes];
            }
        }

        if ($entries === []) {
            return;
        }

        $count = count($entries);
        $ico = pack('vvv', 0, 1, $count);
        $offset = 6 + ($count * 16);
        $imageData = '';

        foreach ($entries as $entry) {
            $dim = $entry['size'] >= 256 ? 0 : $entry['size'];
            $len = strlen($entry['data']);
            $ico .= pack('CCCCvvVV', $dim, $dim, 0, 0, 1, 32, $len, $offset);
            $imageData .= $entry['data'];
            $offset += $len;
        }

        File::put(public_path('favicon.ico'), $ico.$imageData);
    }

    /**
     * Ensure all responsive icon sizes exist if a master/fallback icon is available.
     */
    public function ensureResponsiveIconsExist(): void
    {
        $missingAny = false;
        foreach (array_keys(self::ICON_SPECS) as $filename) {
            if (! File::exists(public_path('assets/pwa/'.$filename))) {
                $missingAny = true;
                break;
            }
        }

        if (! $missingAny) {
            return;
        }

        $candidates = [
            public_path(Setting::getString('pwa_master_icon_path', 'assets/pwa/icon-512.png')),
            public_path('assets/pwa/master.png'),
            public_path('assets/pwa/icon-512.png'),
            public_path('assets/pwa/icon-192.png'),
        ];

        foreach ($candidates as $candidate) {
            if ($candidate && File::exists($candidate)) {
                $this->generateAllFromSource(
                    $candidate,
                    Setting::getString('pwa_icon_bg_color', '#fdfbf7'),
                    Setting::getInt('pwa_icon_padding_pct', 14),
                );
                break;
            }
        }
    }

    /**
     * Build a W3C cross-OS Web App Manifest array reflecting current Admin PWA settings.
     *
     * @return array<string, mixed>
     */
    public function buildManifestPayload(): array
    {
        $settings = Setting::cached();
        $v = (string) ($settings['pwa_icon_version'] ?? '1');

        $icons = [];
        $manifestSizes = [
            ['file' => 'favicon-48x48.png', 'sizes' => '48x48', 'purpose' => 'any'],
            ['file' => 'icon-72x72.png', 'sizes' => '72x72', 'purpose' => 'any'],
            ['file' => 'icon-96x96.png', 'sizes' => '96x96', 'purpose' => 'any'],
            ['file' => 'icon-128x128.png', 'sizes' => '128x128', 'purpose' => 'any'],
            ['file' => 'icon-144x144.png', 'sizes' => '144x144', 'purpose' => 'any'],
            ['file' => 'icon-152x152.png', 'sizes' => '152x152', 'purpose' => 'any'],
            ['file' => 'apple-touch-icon.png', 'sizes' => '180x180', 'purpose' => 'any'],
            ['file' => 'icon-192x192.png', 'sizes' => '192x192', 'purpose' => 'any'],
            ['file' => 'icon-256x256.png', 'sizes' => '256x256', 'purpose' => 'any'],
            ['file' => 'icon-384x384.png', 'sizes' => '384x384', 'purpose' => 'any'],
            ['file' => 'icon-512x512.png', 'sizes' => '512x512', 'purpose' => 'any'],
            ['file' => 'maskable-192x192.png', 'sizes' => '192x192', 'purpose' => 'maskable'],
            ['file' => 'maskable-512x512.png', 'sizes' => '512x512', 'purpose' => 'maskable'],
        ];

        foreach ($manifestSizes as $entry) {
            $rel = 'assets/pwa/'.$entry['file'];
            $src = File::exists(public_path($rel)) ? $rel."?v={$v}" : "assets/pwa/icon-512.png?v={$v}";
            $icons[] = [
                'src' => $src,
                'sizes' => $entry['sizes'],
                'type' => 'image/png',
                'purpose' => $entry['purpose'],
            ];
        }

        $shortcutIcon = File::exists(public_path('assets/pwa/icon-192x192.png'))
            ? "assets/pwa/icon-192x192.png?v={$v}"
            : "assets/pwa/icon-192.png?v={$v}";

        return [
            'id' => $v !== '1' ? './?v='.$v : './',
            'name' => (string) ($settings['pwa_app_name'] ?? 'Draw & Guess Royale'),
            'short_name' => (string) ($settings['pwa_short_name'] ?? 'DrawGuess'),
            'description' => (string) ($settings['pwa_description'] ?? 'Real-time multiplayer drawing and guessing party game.'),
            'start_url' => './',
            'scope' => './',
            'display' => (string) ($settings['pwa_display_mode'] ?? 'standalone'),
            'orientation' => (string) ($settings['pwa_orientation'] ?? 'any'),
            'background_color' => (string) ($settings['pwa_background_color'] ?? '#fdfbf7'),
            'theme_color' => (string) ($settings['pwa_theme_color'] ?? '#ffeb3b'),
            'categories' => ['games', 'entertainment'],
            'icons' => $icons,
            'shortcuts' => [
                [
                    'name' => 'Create or Join Room',
                    'short_name' => 'Play Now',
                    'url' => './',
                    'icons' => [['src' => $shortcutIcon, 'sizes' => '192x192', 'type' => 'image/png']],
                ],
                [
                    'name' => 'How to Play',
                    'short_name' => 'Rules',
                    'url' => './how-to-play',
                    'icons' => [['src' => $shortcutIcon, 'sizes' => '192x192', 'type' => 'image/png']],
                ],
            ],
        ];
    }

    public function syncStaticManifest(): void
    {
        $json = json_encode($this->buildManifestPayload(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if (is_string($json)) {
            File::put(public_path('manifest.json'), $json."\n");
        }
    }

    /**
     * Return file inventory for Admin PWA Studio display.
     *
     * @return array<int, array<string, mixed>>
     */
    public function inventory(): array
    {
        $items = [];
        foreach (self::ICON_SPECS as $filename => $spec) {
            $rel = 'assets/pwa/'.$filename;
            $full = public_path($rel);
            $exists = File::exists($full);
            $items[] = [
                'filename' => $filename,
                'path' => $rel,
                'size' => $spec['size'],
                'purpose' => $spec['purpose'],
                'label' => $spec['label'],
                'os' => $spec['os'],
                'exists' => $exists,
                'size_kb' => $exists ? (int) ceil(File::size($full) / 1024) : 0,
            ];
        }

        return $items;
    }

    private function createTransparentCanvas(int $size): GdImage
    {
        $img = imagecreatetruecolor($size, $size);
        imagealphablending($img, false);
        imagesavealpha($img, true);
        $transparent = imagecolorallocatealpha($img, 0, 0, 0, 127);
        imagefilledrectangle($img, 0, 0, $size, $size, $transparent);
        imagealphablending($img, true);

        return $img;
    }

    /**
     * @return array{0: int, 1: int, 2: int}
     */
    private function hexToRgb(string $hex): array
    {
        $clean = ltrim(trim($hex), '#');
        if (strlen($clean) === 3) {
            $clean = $clean[0].$clean[0].$clean[1].$clean[1].$clean[2].$clean[2];
        }
        if (strlen($clean) !== 6 || ! ctype_xdigit($clean)) {
            return [253, 251, 247];
        }

        return [
            (int) hexdec(substr($clean, 0, 2)),
            (int) hexdec(substr($clean, 2, 2)),
            (int) hexdec(substr($clean, 4, 2)),
        ];
    }
}
