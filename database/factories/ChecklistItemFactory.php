<?php

namespace Database\Factories;

use App\Models\ChecklistItem;
use App\Models\ReportTask;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ChecklistItem> */
class ChecklistItemFactory extends Factory
{
    protected $model = ChecklistItem::class;

    public function definition(): array
    {
        return ['report_task_id' => ReportTask::factory(), 'title' => 'Review assignment', 'sort_order' => 0];
    }
}
