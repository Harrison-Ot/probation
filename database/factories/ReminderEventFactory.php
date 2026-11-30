<?php

namespace Database\Factories;

use App\Models\CaseRecord;
use App\Models\ReminderEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ReminderEvent> */
class ReminderEventFactory extends Factory
{
    protected $model = ReminderEvent::class;

    public function definition(): array
    {
        return ['case_id' => CaseRecord::factory(), 'subject_type' => 'report', 'subject_id' => 1, 'rule_key' => 'synthetic-'.fake()->unique()->numerify('######'), 'target_date' => now()->addDays(7)->toDateString(), 'channel' => 'in_app', 'scheduled_at' => now(), 'status' => 'Pending'];
    }
}
