<?php

namespace Database\Factories;

use App\Models\CaseRecord;
use App\Models\ReportTask;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ReportTask> */
class ReportTaskFactory extends Factory
{
    protected $model = ReportTask::class;

    public function definition(): array
    {
        return ['case_id' => CaseRecord::factory(), 'due_date' => now()->addDays(7)->toDateString(), 'status' => 'Not started'];
    }
}
