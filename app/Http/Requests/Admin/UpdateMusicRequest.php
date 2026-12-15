<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMusicRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $safeAssetUrlRule = [
            'nullable',
            'string',
            'max:500',
            static function (string $attribute, mixed $value, \Closure $fail): void {
                if (! is_string($value) || trim($value) === '') {
                    return;
                }

                $trimmed = trim($value);
                $isSafeLocal = str_starts_with($trimmed, 'assets/') && ! str_contains($trimmed, '..');
                $isSafeHttp = (bool) preg_match('/^https?:\/\//i', $trimmed);

                if (! $isSafeLocal && ! $isSafeHttp) {
                    $fail('Audio URL must be a valid HTTP(S) URL or local assets/ path.');
                }
            },
        ];

        return [
            'enabled' => ['nullable'],
            'url' => $safeAssetUrlRule,
            'volume' => ['nullable', 'numeric', 'min:0', 'max:1'],
            'sfx_enabled' => ['nullable'],
            'sfx_volume' => ['nullable', 'numeric', 'min:0', 'max:1'],
            'music_play_scope' => ['nullable', 'string', Rule::in(['breaks', 'always', 'lobby_only'])],
            'sfx_profile' => ['nullable', 'string', Rule::in(['playful', 'arcade', 'soft'])],
            'results_music_mode' => ['nullable', 'string', Rule::in(['pause_bgm', 'mix'])],
            'results_music_enabled' => ['nullable'],
            'results_music_url' => $safeAssetUrlRule,
            'results_music_volume' => ['nullable', 'numeric', 'min:0', 'max:1'],
            'results_music_file' => ['nullable', 'file', 'mimes:mp3,wav,ogg', 'max:20480'],
            'chat_sfx_mode' => ['nullable', 'string', Rule::in(['enabled', 'disabled', 'hidden'])],
            'music_file' => ['nullable', 'file', 'mimetypes:audio/mpeg,audio/mp3,application/octet-stream', 'extensions:mp3', 'max:20480'],
            'sfx_cues' => ['nullable', 'array'],
            'sfx_cues.*.enabled' => ['nullable'],
            'sfx_cues.*.url' => $safeAssetUrlRule,
            'sfx_cues.*.volume' => ['nullable', 'numeric', 'min:0', 'max:1'],
            'sfx_files' => ['nullable', 'array'],
            'sfx_files.*' => ['nullable', 'file', 'mimes:mp3,wav,ogg', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'music_file.extensions' => 'Security: Only MP3 files are permitted.',
            'music_file.mimetypes' => 'Security: Uploaded file must be a valid MP3 audio file.',
            'music_file.max' => 'Audio file may not exceed 20 MB.',
            'results_music_file.mimes' => 'Result screen music must be an MP3, WAV, or OGG file.',
            'results_music_file.max' => 'Result screen music file may not exceed 20 MB.',
            'sfx_files.*.mimes' => 'Sound effect clips must be MP3, WAV, or OGG files.',
            'sfx_files.*.max' => 'Each sound effect clip may not exceed 5 MB.',
        ];
    }
}
