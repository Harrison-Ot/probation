<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\ChecklistItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $report_task_id
 * @property string $title
 * @property CarbonInterface|null $completed_at
 * @property int $sort_order
 */
#[Fillable(['report_task_id', 'title', 'completed_at', 'sort_order'])]
class ChecklistItem extends Model
{
    /** @use HasFactory<ChecklistItemFactory> */
    use HasFactory;

    protected $table = 'checklist_items';

    /** @return array<string,string> */
    protected function casts(): array
    {
        return [
            'completed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<ReportTask,$this> */
    public function reportTask(): BelongsTo
    {
        return $this->belongsTo(ReportTask::class, 'report_task_id');
    }
}
