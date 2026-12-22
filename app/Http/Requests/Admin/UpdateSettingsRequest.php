<?php

namespace App\Http\Requests\Admin;

use App\Enums\RoomDifficulty;
use App\Models\Setting;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSettingsRequest extends FormRequest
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
            'maintenance_mode' => ['nullable'],
            'maintenance_message' => ['nullable', 'string', 'max:255'],
            'announcement_banner' => ['nullable', 'string', 'max:255'],

            'max_rooms' => ['required', 'integer', 'min:1', 'max:5000'],
            'allow_room_creation' => ['nullable'],
            'allow_public_rooms' => ['nullable'],
            'allow_midgame_join' => ['nullable'],
            'midgame_join_visibility' => ['nullable', 'string', Rule::in(['all', 'public_only', 'private_only'])],
            'midgame_show_in_public_lobby' => ['nullable'],
            'midgame_allow_final_round' => ['nullable'],
            'midgame_allow_draw_turn' => ['nullable'],
            'midgame_initial_score_mode' => ['nullable', 'string', Rule::in(['zero', 'min_player', 'half_avg'])],
            'default_max_rounds' => ['required', 'integer', 'min:1', 'max:30'],
            'default_round_duration' => ['required', 'integer', 'min:15', 'max:300'],
            'default_max_players' => ['required', 'integer', 'min:2', 'max:40'],
            'default_word_difficulty' => ['required', 'string', Rule::in(array_column(RoomDifficulty::cases(), 'value'))],
            'max_players_limit' => ['required', 'integer', 'min:2', 'max:40'],
            'max_rounds_limit' => ['required', 'integer', 'min:1', 'max:30'],
            'min_players_to_start' => ['required', 'integer', 'min:1', 'max:6'],

            'choosing_duration' => ['required', 'integer', 'min:5', 'max:60'],
            'round_end_duration' => ['required', 'integer', 'min:3', 'max:30'],
            'results_countdown_seconds' => ['nullable', 'integer', 'min:5', 'max:180'],
            'word_options_count' => ['required', 'integer', 'min:1', 'max:6'],
            'hints_enabled' => ['nullable'],
            'close_guess_hints_enabled' => ['nullable'],
            'reactions_enabled' => ['nullable'],
            'skip_turn_enabled' => ['nullable'],
            'chat_sfx_mode' => ['nullable', 'string', Rule::in(['enabled', 'disabled', 'hidden'])],
            'results_music_enabled' => ['nullable'],
            'voice_chat_enabled' => ['nullable'],
            'voice_chat_scope' => ['nullable', 'string', Rule::in(['always', 'lobby_only', 'game_only', 'disabled'])],
            'voice_mute_drawer' => ['nullable'],
            'voice_guess_enabled' => ['nullable'],
            'voice_guess_auto_submit' => ['nullable'],
            'voice_guess_lang' => ['nullable', 'string', Rule::in(array_keys(Setting::voiceGuessLanguages()))],
            'voice_max_participants' => ['nullable', 'integer', 'min:2', 'max:40'],
            'voice_ice_servers_json' => [
                'nullable',
                'string',
                'max:4000',
                static function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! is_string($value) || trim($value) === '') {
                        return;
                    }
                    $decoded = json_decode($value, true);
                    if (! is_array($decoded)) {
                        $fail('ICE / TURN server configuration must be a valid JSON array.');

                        return;
                    }
                    foreach ($decoded as $entry) {
                        if (! is_array($entry) || empty($entry['urls'])) {
                            $fail('Each ICE server object must contain a "urls" field.');

                            return;
                        }
                        $urls = is_array($entry['urls']) ? $entry['urls'] : [$entry['urls']];
                        foreach ($urls as $u) {
                            if (! is_string($u) || ! preg_match('/^(stuns?|turns?):/i', trim($u))) {
                                $fail('ICE server URLs must begin with stun:, stuns:, turn:, or turns:.');

                                return;
                            }
                        }
                    }
                },
            ],
            'profanity_filter_enabled' => ['nullable'],
            'blocked_words' => ['nullable', 'string', 'max:5000'],

            'guess_base_score' => ['required', 'integer', 'min:1', 'max:500'],
            'guess_min_score' => ['required', 'integer', 'min:1', 'max:100'],
            'first_guess_bonus' => ['required', 'integer', 'min:0', 'max:200'],
            'second_guess_bonus' => ['required', 'integer', 'min:0', 'max:200'],
            'third_guess_bonus' => ['required', 'integer', 'min:0', 'max:200'],
            'hint_penalty' => ['required', 'integer', 'min:0', 'max:100'],
            'drawer_bonus_per_guess' => ['required', 'integer', 'min:0', 'max:200'],

            'player_timeout_seconds' => ['required', 'integer', 'min:15', 'max:600'],
            'cleanup_player_minutes' => ['required', 'integer', 'min:5', 'max:1440'],
            'cleanup_empty_room_hours' => ['required', 'integer', 'min:1', 'max:168'],
            'cleanup_old_room_hours' => ['required', 'integer', 'min:1', 'max:720'],
        ];
    }
}
