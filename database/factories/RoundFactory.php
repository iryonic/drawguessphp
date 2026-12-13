<?php

namespace Database\Factories;

use App\Enums\RoundStatus;
use App\Models\Room;
use App\Models\Round;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Round>
 */
class RoundFactory extends Factory
{
    protected $model = Round::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'room_id' => Room::factory(),
            'round_number' => 1,
            'drawer_id' => null,
            'word_id' => null,
            'word_options' => null,
            'hints_mask' => null,
            'start_time' => now(),
            'end_time' => now()->addSeconds(15),
            'status' => RoundStatus::Choosing,
        ];
    }
}
