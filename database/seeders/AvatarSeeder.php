<?php

namespace Database\Seeders;

use App\Models\Avatar;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;

class AvatarSeeder extends Seeder
{
    /**
     * @var array<int, string>
     */
    public const array DEFAULT_AVATARS = [
        '🐱', '🐶', '🦁', '🦊', '🐸', '🐼', '🐨', '🐷',
        '🐵', '🦄', '🐙', '🐯', '🐧', '🦖', '🐝', '👾',
        '🤖', '👽', '👻', '🤡', '🤠', '🎃', '🍕', '🌮',
    ];

    public function run(): void
    {
        foreach (self::DEFAULT_AVATARS as $emoji) {
            Avatar::query()->firstOrCreate(['emoji' => $emoji]);
        }

        Cache::forget('api:avatars');
    }
}
