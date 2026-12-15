<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTimingRequest extends FormRequest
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
            'default_round_duration' => ['required', 'integer', 'min:10', 'max:600'],
            'min_round_duration' => ['required', 'integer', 'min:10', 'max:120'],
            'max_round_duration' => ['required', 'integer', 'min:30', 'max:600'],
            'choosing_duration' => ['required', 'integer', 'min:5', 'max:90'],
            'countdown_duration' => ['required', 'integer', 'min:0', 'max:15'],
            'round_end_duration' => ['required', 'integer', 'min:3', 'max:45'],
            'results_countdown_seconds' => ['nullable', 'integer', 'min:5', 'max:180'],
            'countdown_warning_seconds' => ['required', 'integer', 'min:0', 'max:30'],

            'hints_enabled' => ['nullable'],
            'first_hint_percent' => ['required', 'integer', 'min:10', 'max:90'],
            'second_hint_percent' => ['required', 'integer', 'min:20', 'max:95'],
            'close_guess_hints_enabled' => ['nullable'],
            'close_guess_cooldown_seconds' => ['required', 'integer', 'min:2', 'max:60'],

            'player_timeout_seconds' => ['required', 'integer', 'min:15', 'max:600'],
            'active_guesser_window_seconds' => ['required', 'integer', 'min:10', 'max:120'],
            'stale_player_purge_seconds' => ['required', 'integer', 'min:60', 'max:1800'],
            'cleanup_player_minutes' => ['required', 'integer', 'min:5', 'max:1440'],
            'cleanup_empty_room_hours' => ['required', 'integer', 'min:1', 'max:168'],
            'cleanup_old_room_hours' => ['required', 'integer', 'min:1', 'max:720'],
        ];
    }
}
