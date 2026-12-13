<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            AdminSeeder::class,
            AvatarSeeder::class,
            WordSeeder::class,
            SettingSeeder::class,
        ]);
    }
}
