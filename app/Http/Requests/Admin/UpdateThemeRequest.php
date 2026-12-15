<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateThemeRequest extends FormRequest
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
        $hexRule = ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'];
        $safeUrlRule = [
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
                    $fail('Asset URL must be a valid HTTP(S) URL or local assets/ path.');
                }
            },
        ];

        return [
            'theme_bg_color' => $hexRule,
            'theme_bg_pattern' => ['required', 'string', Rule::in(['dots', 'grid', 'diagonal', 'cross', 'clean'])],
            'theme_pattern_color' => $hexRule,
            'theme_pattern_size' => ['required', 'integer', 'min:12', 'max:48'],
            'theme_ink_color' => $hexRule,
            'theme_card_bg' => $hexRule,
            'theme_input_bg' => $hexRule,
            'theme_avatar_selected_bg' => $hexRule,
            'theme_accent_yellow' => $hexRule,
            'theme_accent_blue' => $hexRule,
            'theme_accent_pink' => $hexRule,
            'theme_accent_green' => $hexRule,
            'theme_accent_purple' => $hexRule,
            'theme_accent_orange' => $hexRule,
            'theme_font_family' => ['required', 'string', Rule::in(['Fredoka', 'Space Grotesk', 'Plus Jakarta Sans', 'Nunito', 'Comic Neue', 'Poppins', 'Outfit', 'Bricolage Grotesque'])],
            'theme_mono_font' => ['required', 'string', Rule::in(['JetBrains Mono', 'Fira Code', 'IBM Plex Mono', 'Space Mono'])],
            'theme_border_width' => ['required', 'integer', 'min:2', 'max:5'],
            'theme_card_radius' => ['required', 'integer', 'min:8', 'max:32'],
            'theme_btn_radius' => ['required', 'integer', 'min:4', 'max:24'],
            'theme_shadow_depth' => ['required', 'integer', 'min:0', 'max:12'],

            'brand_logo_url' => $safeUrlRule,
            'brand_favicon_url' => $safeUrlRule,
            'logo_file' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp,gif', 'max:4096'],
            'favicon_file' => ['nullable', 'file', 'mimes:png,ico,jpg,jpeg,webp', 'max:2048'],

            'game_palette_colors' => ['required', 'string', 'max:500'],
            'game_canvas_bg' => $hexRule,
            'game_min_brush_size' => ['required', 'integer', 'min:1', 'max:15'],
            'game_max_brush_size' => ['required', 'integer', 'min:10', 'max:80'],
            'game_default_brush_size' => ['required', 'integer', 'min:1', 'max:40'],
            'game_enable_fill' => ['nullable'],
            'game_enable_eraser' => ['nullable'],
            'game_enable_shapes' => ['nullable'],
            'game_enable_undo' => ['nullable'],
            'game_enable_clear' => ['nullable'],
            'game_enable_download' => ['nullable'],
            'game_show_confetti' => ['nullable'],
            'game_reaction_emojis' => ['required', 'string', 'max:120'],
            'lobby_round_options' => ['required', 'string', 'max:60'],
            'lobby_duration_options' => ['required', 'string', 'max:60'],
            'custom_css' => ['nullable', 'string', 'max:8000'],
        ];
    }
}
