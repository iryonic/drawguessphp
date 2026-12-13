<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCmsRequest extends FormRequest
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
        return [
            'site_name' => ['required', 'string', 'max:60'],
            'cms_hero_badge' => ['required', 'string', 'max:60'],
            'cms_hero_title' => ['required', 'string', 'max:60'],
            'cms_hero_highlight' => ['required', 'string', 'max:60'],
            'cms_hero_subtitle' => ['nullable', 'string', 'max:120'],
            'cms_lobby_create_btn' => ['required', 'string', 'max:40'],
            'cms_lobby_join_btn' => ['required', 'string', 'max:40'],
            'cms_create_modal_title' => ['required', 'string', 'max:60'],
            'cms_create_modal_subtitle' => ['nullable', 'string', 'max:120'],
            'cms_game_logo' => ['required', 'string', 'max:30'],
            'cms_meta_description' => ['nullable', 'string', 'max:320'],
            'cms_meta_keywords' => ['nullable', 'string', 'max:320'],
            'cms_theme_color' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'announcement_banner' => ['nullable', 'string', 'max:255'],
            'cms_footer_prefix' => ['nullable', 'string', 'max:60'],
            'cms_footer_author' => ['nullable', 'string', 'max:60'],
            'cms_footer_url' => [
                'nullable',
                'string',
                'max:255',
                static function (string $attribute, mixed $value, \Closure $fail): void {
                    if (is_string($value) && trim($value) !== '' && ! preg_match('/^https?:\/\//i', trim($value))) {
                        $fail('Footer author URL must start with http:// or https://');
                    }
                },
            ],
            'cms_show_admin_link' => ['nullable'],
            'cms_show_how_to_play_link' => ['nullable'],
            'cms_show_feedback_link' => ['nullable'],
            'cms_show_pwa_prompt' => ['nullable'],
            'cms_pwa_title' => ['required', 'string', 'max:60'],
            'cms_pwa_desc' => ['nullable', 'string', 'max:180'],
            'cms_how_to_play_title' => ['required', 'string', 'max:80'],
            'cms_how_to_play_subtitle' => ['nullable', 'string', 'max:200'],
            'cms_how_to_play_overview' => ['nullable', 'string', 'max:1200'],
            'cms_how_to_play_cta_title' => ['nullable', 'string', 'max:80'],
            'cms_how_to_play_cta_btn' => ['nullable', 'string', 'max:50'],
            'cms_feedback_title' => ['required', 'string', 'max:60'],
            'cms_feedback_subtitle' => ['nullable', 'string', 'max:180'],
            'cms_feedback_placeholder' => ['nullable', 'string', 'max:180'],
            'cms_feedback_button' => ['required', 'string', 'max:50'],
            'cms_feedback_success_title' => ['required', 'string', 'max:80'],
            'cms_feedback_success_message' => ['nullable', 'string', 'max:200'],
            'steps' => ['nullable', 'array', 'max:12'],
            'steps.*.title' => ['nullable', 'string', 'max:100'],
            'steps.*.body' => ['nullable', 'string', 'max:500'],
            'steps.*.chips' => ['nullable', 'string', 'max:200'],
            'tips' => ['nullable', 'array', 'max:12'],
            'tips.*.title' => ['nullable', 'string', 'max:100'],
            'tips.*.body' => ['nullable', 'string', 'max:350'],
            'faqs' => ['nullable', 'array', 'max:20'],
            'faqs.*.question' => ['nullable', 'string', 'max:200'],
            'faqs.*.answer' => ['nullable', 'string', 'max:800'],
        ];
    }
}
