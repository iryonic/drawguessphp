<?php

namespace Database\Factories;

use App\Enums\RoomDifficulty;
use App\Enums\RoomStatus;
use App\Models\Room;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Room>
 */
class RoomFactory extends Factory
{
    protected $model = Room::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'room_code' => Str::upper(Str::random(5)),
            'host_id' => null,
            'current_round' => 1,
            'max_rounds' => 3,
            'round_duration' => 60,
            'max_players' => 8,
            'word_difficulty' => RoomDifficulty::Mixed,
            'word_category' => 'all',
            'custom_words' => [],
            'used_word_ids' => [],
            'used_custom_words' => [],
            'status' => RoomStatus::Lobby,
            'is_public' => false,
            'voice_enabled' => true,
            'room_name' => null,
            'created_at' => now(),
        ];
    }

    public function playing(): static
    {
        return $this->state(fn (): array => ['status' => RoomStatus::Playing]);
    }

    public function finished(): static
    {
        return $this->state(fn (): array => ['status' => RoomStatus::Finished]);
    }
}
