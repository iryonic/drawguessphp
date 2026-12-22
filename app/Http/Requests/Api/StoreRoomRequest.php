<?php

namespace App\Http\Requests\Api;

use App\Enums\RoomDifficulty;
use App\Models\Setting;
use App\Models\Word;
use Illuminate\Validation\Rule;

class StoreRoomRequest extends ApiFormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $maxRoundsLimit = max(2, min(30, Setting::getInt('max_rounds_limit', 20)));
        $maxPlayersLimit = max(2, min(40, Setting::getInt('max_players_limit', 10)));
        $minDurationLimit = max(10, min(120, Setting::getInt('min_round_duration', 15)));
        $maxDurationLimit = max($minDurationLimit + 15, min(600, Setting::getInt('max_round_duration', 300)));
        $categories = array_merge(['all'], array_keys(Word::categories()));

        return [
            'username' => ['required', 'string', 'max:50'],
            'avatar' => ['nullable', 'string', 'max:255'],
            'max_rounds' => ['nullable', 'integer', 'min:1', 'max:'.$maxRoundsLimit],
            'round_duration' => ['nullable', 'integer', 'min:'.$minDurationLimit, 'max:'.$maxDurationLimit],
            'max_players' => ['nullable', 'integer', 'min:2', 'max:'.$maxPlayersLimit],
            'word_difficulty' => ['nullable', 'string', Rule::in(array_column(RoomDifficulty::cases(), 'value'))],
            'word_category' => ['nullable', 'string', Rule::in($categories)],
            'custom_words' => ['nullable', 'string', 'max:2000'],
            'is_public' => ['nullable'],
            'allow_midgame_join' => ['nullable'],
            'room_name' => ['nullable', 'string', 'max:60'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'username.required' => 'Username is required',
        ];
    }
}
