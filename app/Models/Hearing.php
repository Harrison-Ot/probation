<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\HearingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $case_id
 * @property CarbonInterface $scheduled_date
 * @property string|null $scheduled_time
 * @property string $status
 * @property string|null $outcome_note
 * @property int|null $supersedes_hearing_id
 */
#[Fillable(['case_id', 'scheduled_date', 'scheduled_time', 'status', 'outcome_note', 'supersedes_hearing_id'])]
class Hearing extends Model
{
    /** @use HasFactory<HearingFactory> */
    use HasFactory;

    protected $table = 'hearings';

    /** @return array<string,string> */
    protected function casts(): array
    {
        return [
            'scheduled_date' => 'date:Y-m-d',
            'outcome_note' => 'encrypted',
        ];
    }

    /** @return BelongsTo<CaseRecord,$this> */
    public function caseRecord(): BelongsTo
    {
        return $this->belongsTo(CaseRecord::class, 'case_id');
    }

    /** @return HasMany<ReportTask,$this> */
    public function reportTasks(): HasMany
    {
        return $this->hasMany(ReportTask::class, 'hearing_id');
    }
}
