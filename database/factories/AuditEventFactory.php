<?php

namespace Database\Factories;

use App\Models\AuditEvent;
use App\Models\CaseRecord;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<AuditEvent> */
class AuditEventFactory extends Factory
{
    protected $model = AuditEvent::class;

    public function definition(): array
    {
        return ['case_id' => CaseRecord::factory(), 'event_type' => 'case.created', 'occurred_at' => now()];
    }
}
