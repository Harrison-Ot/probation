<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\ReportTaskFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $case_id
 * @property int|null $hearing_id
 * @property CarbonInterface $due_date
 * @property string $status
 * @property CarbonInterface|null $submitted_at
 * @property string|null $submission_method
 */
#[Fillable(['case_id', 'hearing_id', 'due_date', 'status', 'submitted_at', 'submission_method'])]
class ReportTask extends Model
{
    /** @use HasFactory<ReportTaskFactory> */
    use HasFactory;

    protected $table = 'report_tasks';

    /** @return array<string,string> */
    protected function casts(): array
    {
        return [
            'due_date' => 'date:Y-m-d',
            'submitted_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<CaseRecord,$this> */
    public function caseRecord(): BelongsTo
    {
        return $this->belongsTo(CaseRecord::class, 'case_id');
    }

    /** @return BelongsTo<Hearing,$this> */
    public function hearing(): BelongsTo
    {
        return $this->belongsTo(Hearing::class, 'hearing_id');
    }

    /** @return HasMany<ChecklistItem,$this> */
    public function checklistItems(): HasMany
    {
        return $this->hasMany(ChecklistItem::class, 'report_task_id');
    }
}
