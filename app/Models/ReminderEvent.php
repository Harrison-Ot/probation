<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\ReminderEventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $case_id
 * @property int $subject_id
 * @property string $subject_type
 * @property string $rule_key
 * @property CarbonInterface $target_date
 * @property string $channel
 * @property CarbonInterface $scheduled_at
 * @property string $status
 * @property CarbonInterface|null $sent_at
 * @property CarbonInterface|null $acknowledged_at
 * @property CarbonInterface|null $snoozed_until
 * @property int $attempts
 * @property string|null $failure_category
 */
#[Fillable(['case_id', 'subject_type', 'subject_id', 'rule_key', 'target_date', 'channel', 'scheduled_at', 'status', 'sent_at', 'acknowledged_at', 'snoozed_until', 'attempts', 'failure_category'])]
class ReminderEvent extends Model
{
    /** @use HasFactory<ReminderEventFactory> */
    use HasFactory;

    protected $table = 'reminder_events';

    /** @return array<string,string> */
    protected function casts(): array
    {
        return [
            'target_date' => 'date:Y-m-d',
            'scheduled_at' => 'datetime',
            'sent_at' => 'datetime',
            'acknowledged_at' => 'datetime',
            'snoozed_until' => 'datetime',
        ];
    }

    /** @return BelongsTo<CaseRecord,$this> */
    public function caseRecord(): BelongsTo
    {
        return $this->belongsTo(CaseRecord::class, 'case_id');
    }
}
