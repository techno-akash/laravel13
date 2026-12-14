<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        Setting::put('marquee_text', 'Winter sale is live — use code WELCOME10 for $10 off your first order!');
    }
}
