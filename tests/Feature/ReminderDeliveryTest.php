<?php

use App\Actions\ReminderIsCurrent;
use App\Jobs\DeliverReminderBatch;
use App\Models\CaseRecord;
use App\Models\ReminderEvent;
use App\Models\ReportTask;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\DeadlineDigest;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

test('queued reminder rechecks deadline and suppresses stale work', function () {
    $case = CaseRecord::factory()->create();
    $task = ReportTask::factory()->create(['case_id' => $case->id, 'due_date' => '2026-12-01']);
    $event = ReminderEvent::factory()->create(['case_id' => $case->id, 'subject_id' => $task->id, 'target_date' => '2026-12-01', 'scheduled_at' => now()->subMinute()]);
    $task->update(['due_date' => '2026-12-15']);
    (new DeliverReminderBatch($case->owner_id, [$event->id]))->handle(app(ReminderIsCurrent::class));
    expect($event->fresh()->status)->toBe('Cancelled');
    expect($event->fresh()->attempts)->toBe(0);
});

test('digest delivery is generic grouped and idempotent', function () {
    Notification::fake([DeadlineDigest::class]);
    $owner = User::factory()->create();
    $case = CaseRecord::factory()->create(['owner_id' => $owner->id]);
    $task = ReportTask::factory()->create(['case_id' => $case->id, 'due_date' => '2026-12-01']);
    Setting::factory()->create(['user_id' => $owner->id, 'email_enabled' => true, 'verified_destination' => $owner->email]);
    $events = collect(['before-7', 'before-3'])->map(fn ($rule) => ReminderEvent::factory()->create(['case_id' => $case->id, 'subject_id' => $task->id, 'target_date' => '2026-12-01', 'channel' => 'email', 'rule_key' => $rule, 'scheduled_at' => now()->subMinute()]));
    $job = new DeliverReminderBatch($owner->id, $events->pluck('id')->all());
    $job->handle(app(ReminderIsCurrent::class));
    $job->handle(app(ReminderIsCurrent::class));
    Notification::assertSentToTimes($owner, DeadlineDigest::class, 1);
    expect(ReminderEvent::where('status', 'Sent')->count())->toBe(2);
    expect(DB::table('reminder_attempts')->count())->toBe(2);
});

test('transient mail failure records attempt for retry without hiding overdue work', function () {
    Notification::shouldReceive('sendNow')->once()->andThrow(new RuntimeException('Synthetic transport failure'));
    $owner = User::factory()->create();
    $case = CaseRecord::factory()->create(['owner_id' => $owner->id]);
    $task = ReportTask::factory()->create(['case_id' => $case->id, 'due_date' => '2026-01-01']);
    Setting::factory()->create(['user_id' => $owner->id, 'email_enabled' => true, 'verified_destination' => $owner->email]);
    $event = ReminderEvent::factory()->create(['case_id' => $case->id, 'subject_id' => $task->id, 'target_date' => '2026-01-01', 'channel' => 'email', 'scheduled_at' => now()->subMinute()]);
    expect(fn () => (new DeliverReminderBatch($owner->id, [$event->id]))->handle(app(ReminderIsCurrent::class)))->toThrow(RuntimeException::class);
    expect($event->fresh()->attempts)->toBe(1);
    expect($event->fresh()->status)->toBe('Pending');
    expect($task->fresh()->status)->toBe('Not started');
    $this->assertDatabaseHas('reminder_attempts', ['reminder_event_id' => $event->id, 'category' => 'transient_provider_failure']);
});

test('repeated scheduler runs send a due in-app event once', function () {
    $this->travelTo(CarbonImmutable::parse('2026-11-25 05:00:00', 'UTC'));
    $case = CaseRecord::factory()->create();
    ReportTask::factory()->create(['case_id' => $case->id, 'due_date' => '2026-12-09']);
    $this->artisan('tracker:reminders')->assertSuccessful();
    $this->artisan('tracker:reminders')->assertSuccessful();
    $this->assertDatabaseHas('reminder_events', ['rule_key' => 'before-14', 'status' => 'Sent', 'attempts' => 1]);
});

test('permanent SMTP failure is visible and is not retried automatically', function () {
    Notification::shouldReceive('sendNow')->once()->andThrow(new RuntimeException('Synthetic rejected destination', 550));
    $owner = User::factory()->create();
    $case = CaseRecord::factory()->create(['owner_id' => $owner->id]);
    $task = ReportTask::factory()->create(['case_id' => $case->id, 'due_date' => '2026-12-01']);
    Setting::factory()->create(['user_id' => $owner->id, 'email_enabled' => true, 'verified_destination' => $owner->email]);
    $event = ReminderEvent::factory()->create(['case_id' => $case->id, 'subject_id' => $task->id, 'target_date' => '2026-12-01', 'channel' => 'email', 'scheduled_at' => now()->subMinute()]);
    $job = new DeliverReminderBatch($owner->id, [$event->id]);
    $job->handle(app(ReminderIsCurrent::class));
    $job->handle(app(ReminderIsCurrent::class));
    expect($event->fresh()->status)->toBe('Failed');
    expect($event->fresh()->attempts)->toBe(1);
    $this->assertDatabaseHas('reminder_attempts', ['reminder_event_id' => $event->id, 'category' => 'permanent_provider_failure']);
});
