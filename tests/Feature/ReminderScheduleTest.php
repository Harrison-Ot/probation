<?php

use App\Actions\GenerateReminders;
use App\Models\CaseRecord;
use App\Models\Hearing;
use App\Models\ReminderEvent;
use App\Models\ReportTask;
use App\Models\Setting;
use Carbon\CarbonImmutable;

test('default offsets use Nairobi calendar dates and deduplicate', function () {
    $this->travelTo(CarbonImmutable::parse('2026-11-25 03:00:00', 'UTC'));
    $case = CaseRecord::factory()->create();
    ReportTask::factory()->create(['case_id' => $case->id, 'due_date' => '2026-12-09']);
    Hearing::factory()->create(['case_id' => $case->id, 'scheduled_date' => '2026-12-09']);
    $generator = app(GenerateReminders::class);
    $generator->forCase($case);
    $generator->forCase($case);
    expect(ReminderEvent::count())->toBe(7);
    $this->assertDatabaseHas('reminder_events', ['subject_type' => 'report', 'rule_key' => 'before-14', 'scheduled_at' => '2026-11-25 05:00:00']);
    $this->assertDatabaseHas('reminder_events', ['subject_type' => 'hearing', 'rule_key' => 'before-7', 'scheduled_at' => '2026-12-02 05:00:00']);
});

test('urgent new case produces immediate in app alert without retroactive backlog', function () {
    $this->travelTo(CarbonImmutable::parse('2026-11-25 10:00:00', 'UTC'));
    $case = CaseRecord::factory()->create();
    ReportTask::factory()->create(['case_id' => $case->id, 'due_date' => '2026-11-26']);
    app(GenerateReminders::class)->forCase($case);
    expect(ReminderEvent::count())->toBe(1);
    $this->assertDatabaseHas('reminder_events', ['rule_key' => 'urgent-entry', 'status' => 'Sent', 'channel' => 'in_app']);
});

test('quiet hours defer ordinary events and overdue reminders use a daily identity', function () {
    $this->travelTo(CarbonImmutable::parse('2026-11-25 00:00:00', 'UTC'));
    $case = CaseRecord::factory()->create();
    Setting::factory()->create(['user_id' => $case->owner_id, 'preferred_time' => '22:00', 'quiet_start' => '20:00', 'quiet_end' => '07:00']);
    ReportTask::factory()->create(['case_id' => $case->id, 'due_date' => '2026-11-24']);
    app(GenerateReminders::class)->forCase($case);
    $this->assertDatabaseHas('reminder_events', ['rule_key' => 'overdue-2026-11-25', 'scheduled_at' => '2026-11-26 04:00:00']);
    expect(ReminderEvent::where('channel', 'email')->count())->toBe(0);
});
