<?php

namespace Database\Factories;

use App\Models\Player;
use App\Models\Room;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Player>
 */
class PlayerFactory extends Factory
{
    protected $model = Player::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'room_id' => Room::factory(),
            'username' => fake()->unique()->userName(),
            'avatar' => '🐱',
            'score' => 0,
            'is_host' => false,
            'turn_order' => 0,
            'last_active' => now(),
            'session_token' => bin2hex(random_bytes(16)),
        ];
    }

    public function host(): static
    {
        return $this->state(fn (): array => ['is_host' => true]);
    }
}
