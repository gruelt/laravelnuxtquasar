<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    /**
     * Seed default settings without overriding existing values.
     */
    public function run(): void
    {
        Setting::query()->firstOrCreate(
            ['key' => Setting::TwoFactorRequiredRoles],
            ['value' => []],
        );
    }
}
