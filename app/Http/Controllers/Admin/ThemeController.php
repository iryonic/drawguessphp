<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateThemeRequest;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;

class ThemeController extends Controller
{
    private const array TOGGLE_KEYS = [
        'game_enable_fill',
        'game_enable_eraser',
        'game_enable_shapes',
        'game_enable_undo',
        'game_enable_clear',
        'game_enable_download',
        'game_show_confetti',
    ];

    public function index(): View
    {
        $settings = Setting::allWithDefaults();

        return view('admin.customize', [
            'settings' => $settings,
            'palette_colors' => Setting::paletteColors(),
            'defaults' => Setting::defaults(),
        ]);
    }

    public function update(UpdateThemeRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        foreach (self::TOGGLE_KEYS as $key) {
            Setting::setValue($key, $request->has($key) ? '1' : '0');
            unset($validated[$key]);
        }

        // Handle optional branding file uploads cleanly
        if ($request->hasFile('logo_file')) {
            $validated['brand_logo_url'] = $this->storeBrandAsset(
                $request->file('logo_file'),
                'logo',
                (string) ($validated['brand_logo_url'] ?? ''),
            );
        }
        unset($validated['logo_file']);

        if ($request->hasFile('favicon_file')) {
            $validated['brand_favicon_url'] = $this->storeBrandAsset(
                $request->file('favicon_file'),
                'favicon',
                (string) ($validated['brand_favicon_url'] ?? ''),
            );
        }
        unset($validated['favicon_file']);

        // Normalize brush size invariants
        $minBrush = max(1, (int) $validated['game_min_brush_size']);
        $maxBrush = max($minBrush + 5, (int) $validated['game_max_brush_size']);
        $defaultBrush = max($minBrush, min($maxBrush, (int) $validated['game_default_brush_size']));
        $validated['game_min_brush_size'] = (string) $minBrush;
        $validated['game_max_brush_size'] = (string) $maxBrush;
        $validated['game_default_brush_size'] = (string) $defaultBrush;

        // Strip closing </style> tags from custom CSS safely
        $rawCss = (string) ($validated['custom_css'] ?? '');
        $validated['custom_css'] = str_ireplace('</style', '', $rawCss);

        foreach ($validated as $key => $value) {
            Setting::setValue($key, trim((string) ($value ?? '')));
        }

        Cache::forget('api:settings');

        return redirect()
            ->route('admin.customize.index')
            ->with('msg', 'Theme, palette, and UI customization settings saved!');
    }

    public function reset(): RedirectResponse
    {
        foreach (Setting::defaults() as $key => $value) {
            if (
                str_starts_with($key, 'theme_')
                || str_starts_with($key, 'brand_')
                || str_starts_with($key, 'game_')
                || $key === 'lobby_round_options'
                || $key === 'lobby_duration_options'
                || $key === 'custom_css'
            ) {
                Setting::setValue($key, $value);
            }
        }

        Cache::forget('api:settings');

        return redirect()
            ->route('admin.customize.index')
            ->with('msg', 'Theme & customization options restored to factory defaults.');
    }

    private function storeBrandAsset(UploadedFile $file, string $prefix, string $previousUrl): string
    {
        $targetDir = public_path('assets/branding');
        File::ensureDirectoryExists($targetDir);

        $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
        $filename = $prefix.'_'.time().'.'.$ext;
        $file->move($targetDir, $filename);

        if (
            str_starts_with($previousUrl, 'assets/branding/'.$prefix.'_')
            && $previousUrl !== 'assets/branding/'.$filename
            && File::exists(public_path($previousUrl))
        ) {
            File::delete(public_path($previousUrl));
        }

        return 'assets/branding/'.$filename;
    }
}
