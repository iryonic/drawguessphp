<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = array_merge(Setting::defaults(), [
            'music_volume' => '0.5',
        ]);

        foreach ($defaults as $key => $value) {
            Setting::query()->firstOrCreate(
                ['setting_key' => $key],
                ['setting_value' => $value],
            );
        }
    }
}
