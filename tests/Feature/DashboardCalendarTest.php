<?php

use App\Models\CaseRecord;
use App\Models\Hearing;
use App\Models\ReportTask;
use App\Models\User;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

test('dashboard classifies Nairobi dates and excludes submitted archived and foreign work', function () {
    $this->travelTo(CarbonImmutable::parse('2026-11-24 22:30:00', 'UTC'));
    $owner = User::factory()->withMfa()->create();
    $case = CaseRecord::factory()->create(['owner_id' => $owner->id]);
    ReportTask::factory()->create(['case_id' => $case->id, 'due_date' => '2026-11-24']);
    ReportTask::factory()->create(['case_id' => $case->id, 'due_date' => '2026-11-25']);
    ReportTask::factory()->create(['case_id' => $case->id, 'due_date' => '2026-11-20', 'status' => 'Submitted']);
    Hearing::factory()->create(['case_id' => $case->id, 'scheduled_date' => '2026-11-26']);
    ReportTask::factory()->create(['due_date' => '2026-11-24']);
    $this->actingAs($owner)->get(route('dashboard'))->assertInertia(fn (Assert $p) => $p->has('overdue', 1)->has('dueSoon', 1)->where('hearingsThisWeek', 1)->where('activeCases', 1));
    $case->update(['archived_at' => now()]);
    $this->get(route('dashboard'))->assertInertia(fn (Assert $p) => $p->has('overdue', 0)->has('dueSoon', 0));
});

test('calendar exposes report and hearing events in the selected week only for owner', function () {
    $owner = User::factory()->withMfa()->create();
    $case = CaseRecord::factory()->create(['owner_id' => $owner->id]);
    ReportTask::factory()->create(['case_id' => $case->id, 'due_date' => '2026-11-25']);
    Hearing::factory()->create(['case_id' => $case->id, 'scheduled_date' => '2026-11-27']);
    ReportTask::factory()->create(['due_date' => '2026-11-25']);
    $this->actingAs($owner)->get(route('calendar', ['date' => '2026-11-25', 'view' => 'week']))->assertInertia(fn (Assert $p) => $p->component('calendar')->has('events', 2)->where('start', '2026-11-23')->where('end','2026-11-29'));
});
