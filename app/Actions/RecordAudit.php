<?php

namespace App\Actions;

use App\Models\AuditEvent;
use App\Models\CaseRecord;

class RecordAudit
{
    public static function write(?int $actorId, CaseRecord $case, string $event, ?string $field = null, ?string $old = null, ?string $new = null, ?string $reason = null): void
    {
        AuditEvent::create(['actor_id' => $actorId, 'case_id' => $case->id, 'event_type' => $event, 'changed_field' => $field, 'old_value' => $old, 'new_value' => $new, 'reason' => $reason, 'occurred_at' => now()]);
    }
}
