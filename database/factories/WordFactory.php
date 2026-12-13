<?php

namespace Database\Factories;

use App\Enums\WordDifficulty;
use App\Models\Word;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Word>
 */
class WordFactory extends Factory
{
    protected $model = Word::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'word' => ucfirst(fake()->unique()->word()),
            'difficulty' => fake()->randomElement(WordDifficulty::cases()),
            'category' => 'general',
        ];
    }
}
