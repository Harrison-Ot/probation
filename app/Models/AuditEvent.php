<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\AuditEventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int|null $case_id
 * @property int|null $actor_id
 * @property string $event_type
 * @property string|null $changed_field
 * @property string|null $old_value
 * @property string|null $new_value
 * @property string|null $reason
 * @property CarbonInterface $occurred_at
 */
#[Fillable(['actor_id', 'case_id', 'event_type', 'changed_field', 'old_value', 'new_value', 'reason', 'occurred_at'])]
class AuditEvent extends Model
{
    /** @use HasFactory<AuditEventFactory> */
    use HasFactory;

    protected $table = 'audit_events';

    public $timestamps = false;

    protected static function booted(): void
    {
        static::updating(fn () => throw new \LogicException('Audit history is append only.'));
        static::deleting(fn () => throw new \LogicException('Audit history is append only.'));
    }

    /** @return array<string,string> */
    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
            'reason' => 'encrypted',
        ];
    }

    /** @return BelongsTo<CaseRecord,$this> */
    public function caseRecord(): BelongsTo
    {
        return $this->belongsTo(CaseRecord::class, 'case_id');
    }
}
