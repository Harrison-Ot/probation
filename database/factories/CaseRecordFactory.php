<?php

namespace Database\Factories;

use App\Models\CaseRecord;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CaseRecord> */
class CaseRecordFactory extends Factory
{
    protected $model = CaseRecord::class;

    public function definition(): array
    {
        return ['owner_id' => User::factory(), 'reference' => 'DEMO-'.fake()->unique()->numerify('######'), 'court_label' => 'Example Court', 'report_type' => 'Pre-sentence report', 'assignment_date' => now()->toDateString(), 'priority' => 'Normal', 'status' => 'Active'];
    }
}
