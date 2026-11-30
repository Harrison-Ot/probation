<?php

namespace Database\Factories;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Setting> */
class SettingFactory extends Factory
{
    protected $model = Setting::class;

    public function definition(): array
    {
        return ['user_id' => User::factory(), 'report_offsets' => [14, 7, 3, 1], 'hearing_offsets' => [7, 3, 1], 'preferred_time' => '08:00', 'email_enabled' => false];
    }
}
