<?php

namespace Database\Factories;

use App\Models\CaseRecord;
use App\Models\Hearing;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Hearing> */
class HearingFactory extends Factory
{
    protected $model = Hearing::class;

    public function definition(): array
    {
        return ['case_id' => CaseRecord::factory(), 'scheduled_date' => now()->addDays(14)->toDateString(), 'status' => 'Scheduled'];
    }
}
