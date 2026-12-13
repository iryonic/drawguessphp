<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePwaRequest extends FormRequest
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

        return [
            'pwa_enabled' => ['nullable'],
            'cms_show_pwa_prompt' => ['nullable'],
            'pwa_app_name' => ['required', 'string', 'max:60'],
            'pwa_short_name' => ['required', 'string', 'max:24'],
            'pwa_description' => ['nullable', 'string', 'max:240'],
            'cms_pwa_title' => ['required', 'string', 'max:60'],
            'cms_pwa_desc' => ['nullable', 'string', 'max:200'],
            'pwa_display_mode' => ['required', 'string', Rule::in(['standalone', 'minimal-ui', 'fullscreen', 'browser'])],
            'pwa_orientation' => ['required', 'string', Rule::in(['any', 'portrait', 'landscape'])],
            'pwa_theme_color' => $hexRule,
            'pwa_background_color' => $hexRule,
            'pwa_icon_bg_color' => $hexRule,
            'pwa_icon_padding_pct' => ['required', 'integer', 'min:0', 'max:25'],
            'app_icon' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp,gif', 'max:5120'],
        ];
    }
}
