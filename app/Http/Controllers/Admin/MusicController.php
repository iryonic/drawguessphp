<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateMusicRequest;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;

class MusicController extends Controller
{
    private const string DEFAULT_TRACK = 'assets/music/lobby_1771165382.mp3';

    public function index(): View
    {
        $settings = Setting::allWithDefaults();

        return view('admin.music', [
            'settings' => $settings,
            'tracks' => $this->listLibraryTracks((string) ($settings['lobby_music_url'] ?? '')),
            'cues' => Setting::soundCues(),
            'sfxClips' => $this->listSfxClips(),
        ]);
    }

    public function update(UpdateMusicRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $enabled = $request->has('enabled') ? '1' : '0';
        $url = trim((string) ($validated['url'] ?? ''));
        $volume = (string) (float) ($validated['volume'] ?? 0.3);
        $msg = 'Settings synchronized successfully!';

        if ($request->hasFile('music_file')) {
            $file = $request->file('music_file');
            $targetDir = public_path('assets/music');
            File::ensureDirectoryExists($targetDir);

            $filename = 'lobby_'.time().'.mp3';
            $file->move($targetDir, $filename);

            $url = 'assets/music/'.$filename;
            $msg = 'Success: Audio asset uploaded and active.';
        }

        Setting::setValue('lobby_music_enabled', $enabled);
        Setting::setValue('lobby_music_url', $url);
        Setting::setValue('music_volume', $volume);

        if ($request->has('sfx_volume')) {
            Setting::setValue('sfx_enabled', $request->has('sfx_enabled') ? '1' : '0');
            Setting::setValue('sfx_volume', (string) (float) $validated['sfx_volume']);
        }

        if (! empty($validated['music_play_scope'])) {
            Setting::setValue('music_play_scope', $validated['music_play_scope']);
        }

        if (! empty($validated['sfx_profile'])) {
            Setting::setValue('sfx_profile', $validated['sfx_profile']);
        }

        if (! empty($validated['results_music_mode'])) {
            Setting::setValue('results_music_mode', $validated['results_music_mode']);
        }

        $submittedCues = $request->input('sfx_cues', []);
        $uploadedFiles = $request->file('sfx_files', []);
        if (is_array($submittedCues) || is_array($uploadedFiles)) {
            $cueMeta = Setting::soundCues();
            foreach ($cueMeta as $cueKey => $meta) {
                $hasCuePayload = is_array($submittedCues) && array_key_exists($cueKey, $submittedCues);
                $hasCueUpload = $request->hasFile("sfx_files.{$cueKey}");
                if (! $hasCuePayload && ! $hasCueUpload) {
                    continue;
                }

                $cueData = $hasCuePayload && is_array($submittedCues[$cueKey]) ? $submittedCues[$cueKey] : [];
                $cueEnabled = $hasCuePayload
                    ? (! empty($cueData['enabled']) ? '1' : '0')
                    : Setting::getString("sfx_cue_{$cueKey}_enabled", '1');
                $cueUrl = trim((string) ($cueData['url'] ?? Setting::getString("sfx_cue_{$cueKey}_url", '')));
                $cueVolume = array_key_exists('volume', $cueData) && is_numeric($cueData['volume'])
                    ? (string) max(0, min(1, (float) $cueData['volume']))
                    : Setting::getString("sfx_cue_{$cueKey}_volume", $meta['default_volume']);

                if ($hasCueUpload) {
                    $sfxFile = $request->file("sfx_files.{$cueKey}");
                    $sfxDir = public_path('assets/sfx');
                    File::ensureDirectoryExists($sfxDir);
                    $ext = strtolower($sfxFile->getClientOriginalExtension() ?: 'mp3');
                    if (! in_array($ext, ['mp3', 'wav', 'ogg'], true)) {
                        $ext = 'mp3';
                    }
                    $sfxName = $cueKey.'_'.time().'.'.$ext;
                    $sfxFile->move($sfxDir, $sfxName);
                    $cueUrl = 'assets/sfx/'.$sfxName;
                    $msg = 'Audio settings and custom sound clip uploaded!';
                }

                Setting::setValue("sfx_cue_{$cueKey}_enabled", $cueEnabled);
                Setting::setValue("sfx_cue_{$cueKey}_url", $cueUrl);
                Setting::setValue("sfx_cue_{$cueKey}_volume", $cueVolume);
            }
        }

        Cache::forget('api:settings');

        return redirect()
            ->route('admin.music.index')
            ->with('msg', $msg);
    }

    public function selectTrack(Request $request): RedirectResponse
    {
        $filename = basename(trim((string) $request->input('filename', '')));
        $fullPath = public_path('assets/music/'.$filename);

        if ($filename === '' || ! str_ends_with(strtolower($filename), '.mp3') || ! File::exists($fullPath)) {
            return redirect()
                ->route('admin.music.index')
                ->with('error', 'Selected audio track was not found.');
        }

        Setting::setValue('lobby_music_url', 'assets/music/'.$filename);
        Cache::forget('api:settings');

        return redirect()
            ->route('admin.music.index')
            ->with('msg', "Activated audio track: {$filename}");
    }

    public function destroyTrack(Request $request): RedirectResponse
    {
        $filename = basename(trim((string) $request->input('filename', '')));
        $relative = 'assets/music/'.$filename;

        if ($filename === '' || $relative === self::DEFAULT_TRACK || ! str_ends_with(strtolower($filename), '.mp3')) {
            return redirect()
                ->route('admin.music.index')
                ->with('error', 'Built-in default track cannot be removed.');
        }

        $fullPath = public_path($relative);
        if (File::exists($fullPath)) {
            File::delete($fullPath);
        }

        if (Setting::getString('lobby_music_url', '') === $relative) {
            Setting::setValue('lobby_music_url', self::DEFAULT_TRACK);
        }

        Cache::forget('api:settings');

        return redirect()
            ->route('admin.music.index')
            ->with('msg', "Deleted track {$filename} from audio library.");
    }

    public function destroySfxClip(Request $request): RedirectResponse
    {
        $filename = basename(trim((string) $request->input('filename', '')));
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $relative = 'assets/sfx/'.$filename;

        if ($filename === '' || ! in_array($ext, ['mp3', 'wav', 'ogg'], true)) {
            return redirect()
                ->route('admin.music.index')
                ->with('error', 'Selected sound effect clip is invalid.');
        }

        $fullPath = public_path($relative);
        if (File::exists($fullPath)) {
            File::delete($fullPath);
        }

        foreach (array_keys(Setting::soundCues()) as $cueKey) {
            if (Setting::getString("sfx_cue_{$cueKey}_url", '') === $relative) {
                Setting::setValue("sfx_cue_{$cueKey}_url", '');
            }
        }

        Cache::forget('api:settings');

        return redirect()
            ->route('admin.music.index')
            ->with('msg', "Deleted sound clip {$filename}.");
    }

    public function reset(): RedirectResponse
    {
        $defaults = Setting::defaults();
        $keys = ['lobby_music_enabled', 'lobby_music_url', 'music_volume', 'sfx_enabled', 'sfx_volume', 'music_play_scope', 'sfx_profile', 'results_music_mode'];
        foreach (array_keys(Setting::soundCues()) as $cueKey) {
            $keys[] = "sfx_cue_{$cueKey}_enabled";
            $keys[] = "sfx_cue_{$cueKey}_url";
            $keys[] = "sfx_cue_{$cueKey}_volume";
        }
        foreach ($keys as $k) {
            Setting::setValue($k, $defaults[$k]);
        }
        Cache::forget('api:settings');

        return redirect()
            ->route('admin.music.index')
            ->with('msg', 'Audio, results screen sound, and SFX cue settings restored to defaults.');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function listSfxClips(): array
    {
        $dir = public_path('assets/sfx');
        if (! File::isDirectory($dir)) {
            return [];
        }

        $clips = [];
        foreach (File::files($dir) as $file) {
            $ext = strtolower($file->getExtension());
            if (! in_array($ext, ['mp3', 'wav', 'ogg'], true)) {
                continue;
            }
            $name = $file->getFilename();
            $clips[] = [
                'filename' => $name,
                'path' => 'assets/sfx/'.$name,
                'size_kb' => (int) ceil($file->getSize() / 1024),
            ];
        }

        usort($clips, static fn (array $a, array $b): int => strcmp($b['filename'], $a['filename']));

        return $clips;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function listLibraryTracks(string $activeUrl): array
    {
        $dir = public_path('assets/music');
        if (! File::isDirectory($dir)) {
            return [];
        }

        $tracks = [];
        foreach (File::files($dir) as $file) {
            if (strtolower($file->getExtension()) !== 'mp3') {
                continue;
            }
            $name = $file->getFilename();
            $relative = 'assets/music/'.$name;
            $tracks[] = [
                'filename' => $name,
                'path' => $relative,
                'size_kb' => (int) ceil($file->getSize() / 1024),
                'is_active' => $activeUrl === $relative,
                'is_default' => $relative === self::DEFAULT_TRACK,
            ];
        }

        usort($tracks, static fn (array $a, array $b): int => strcmp($b['filename'], $a['filename']));

        return $tracks;
    }
}
