<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\CaseRecordFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $owner_id
 * @property string $reference
 * @property string $court_label
 * @property string $report_type
 * @property CarbonInterface $assignment_date
 * @property string $status
 * @property string $priority
 * @property string|null $operational_note
 * @property CarbonInterface|null $archived_at
 */
#[Fillable(['owner_id', 'reference', 'court_label', 'report_type', 'assignment_date', 'status', 'priority', 'operational_note', 'archived_at'])]
class CaseRecord extends Model
{
    /** @use HasFactory<CaseRecordFactory> */
    use HasFactory;

    protected $table = 'cases';

    /** @return array<string,string> */
    protected function casts(): array
    {
        return [
            'assignment_date' => 'date:Y-m-d',
            'archived_at' => 'datetime',
            'operational_note' => 'encrypted',
        ];
    }

    /** @return BelongsTo<User,$this> */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /** @return HasMany<Hearing,$this> */
    public function hearings(): HasMany
    {
        return $this->hasMany(Hearing::class, 'case_id');
    }

    /** @return HasMany<ReportTask,$this> */
    public function reportTasks(): HasMany
    {
        return $this->hasMany(ReportTask::class, 'case_id');
    }

    /** @return HasMany<AuditEvent,$this> */
    public function auditEvents(): HasMany
    {
        return $this->hasMany(AuditEvent::class, 'case_id');
    }

    /** @return HasMany<ReminderEvent,$this> */
    public function reminderEvents(): HasMany
    {
        return $this->hasMany(ReminderEvent::class, 'case_id');
    }
}
