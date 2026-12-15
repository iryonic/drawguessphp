<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdatePwaRequest;
use App\Models\Setting;
use App\Services\PwaIconService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;
use RuntimeException;

class PwaController extends Controller
{
    private const array BOOLEAN_KEYS = [
        'pwa_enabled',
        'cms_show_pwa_prompt',
    ];

    public function index(PwaIconService $pwaIcons): View
    {
        try {
            $pwaIcons->ensureResponsiveIconsExist();
        } catch (RuntimeException) {
            // Gracefully display inventory even if GD unavailable
        }

        return view('admin.pwa', [
            'settings' => Setting::allWithDefaults(),
            'inventory' => $pwaIcons->inventory(),
            'gd_available' => function_exists('imagecreatetruecolor'),
        ]);
    }

    public function update(UpdatePwaRequest $request, PwaIconService $pwaIcons): RedirectResponse
    {
        $validated = $request->validated();
        $oldBg = Setting::getString('pwa_icon_bg_color', '#fdfbf7');
        $oldPad = Setting::getInt('pwa_icon_padding_pct', 14);

        foreach (self::BOOLEAN_KEYS as $key) {
            Setting::setValue($key, $request->has($key) ? '1' : '0');
            unset($validated[$key]);
        }

        $newBg = (string) $validated['pwa_icon_bg_color'];
        $newPad = (int) $validated['pwa_icon_padding_pct'];
        unset($validated['app_icon']);

        foreach ($validated as $key => $value) {
            Setting::setValue($key, trim((string) ($value ?? '')));
        }

        $msg = 'PWA settings updated.';

        try {
            if ($request->hasFile('app_icon')) {
                $masterPath = $pwaIcons->storeAndGenerate($request->file('app_icon'), $newBg, $newPad);
                Setting::setValue('pwa_master_icon_path', $masterPath);
                Setting::setValue('pwa_icon_version', (string) time());
                $msg = 'App icon uploaded and all '.count(PwaIconService::ICON_SPECS).' responsive cross-OS icon sizes generated!';
            } elseif ($newBg !== $oldBg || $newPad !== $oldPad) {
                $masterCandidate = public_path(Setting::getString('pwa_master_icon_path', 'assets/pwa/icon-512.png'));
                if (File::exists($masterCandidate)) {
                    $pwaIcons->generateAllFromSource($masterCandidate, $newBg, $newPad);
                    Setting::setValue('pwa_icon_version', (string) time());
                    $msg = 'PWA settings saved and adaptive icon safe-zone sizes regenerated!';
                }
            }
        } catch (RuntimeException $e) {
            Cache::forget('api:settings');

            return redirect()
                ->route('admin.pwa.index')
                ->with('error', $e->getMessage());
        }

        Cache::forget('api:settings');
        $pwaIcons->syncStaticManifest();

        return redirect()
            ->route('admin.pwa.index')
            ->with('msg', $msg);
    }

    public function regenerate(PwaIconService $pwaIcons): RedirectResponse
    {
        $candidates = [
            public_path(Setting::getString('pwa_master_icon_path', 'assets/pwa/icon-512.png')),
            public_path('assets/pwa/master.png'),
            public_path('assets/pwa/icon-512.png'),
            public_path('assets/pwa/icon-192.png'),
        ];

        $source = collect($candidates)->first(static fn (string $p): bool => File::exists($p));
        if (! is_string($source)) {
            return redirect()
                ->route('admin.pwa.index')
                ->with('error', 'No master icon file found on disk to regenerate from.');
        }

        try {
            $pwaIcons->generateAllFromSource(
                $source,
                Setting::getString('pwa_icon_bg_color', '#fdfbf7'),
                Setting::getInt('pwa_icon_padding_pct', 14),
            );
            Setting::setValue('pwa_icon_version', (string) time());
            Cache::forget('api:settings');
            $pwaIcons->syncStaticManifest();
        } catch (RuntimeException $e) {
            return redirect()
                ->route('admin.pwa.index')
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.pwa.index')
            ->with('msg', 'All '.count(PwaIconService::ICON_SPECS).' cross-OS responsive PWA icons regenerated cleanly!');
    }

    public function reset(PwaIconService $pwaIcons): RedirectResponse
    {
        foreach (Setting::defaults() as $key => $value) {
            if (str_starts_with($key, 'pwa_') || in_array($key, ['cms_show_pwa_prompt', 'cms_pwa_title', 'cms_pwa_desc'], true)) {
                Setting::setValue($key, $value);
            }
        }

        Setting::setValue('pwa_icon_version', (string) time());
        Cache::forget('api:settings');
        $pwaIcons->syncStaticManifest();

        return redirect()
            ->route('admin.pwa.index')
            ->with('msg', 'PWA settings restored to defaults.');
    }
}
