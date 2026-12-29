<?php

use App\Models\CaseRecord;
use App\Models\ReminderEvent;
use App\Models\ReportTask;
use App\Models\User;
use App\Notifications\DeadlineDigest;
use Inertia\Testing\AssertableInertia as Assert;

test('email reminder identifies its case and court and contains an authenticated workspace link', function () {
    $owner = User::factory()->make();
    $case = CaseRecord::factory()->make(['reference' => 'CASE-123', 'court_label' => 'Central Court']);
    $event = ReminderEvent::factory()->make(['subject_type' => 'report', 'target_date' => '2026-12-30']);
    $event->setRelation('caseRecord', $case);
    $message = (new DeadlineDigest(collect([$event])))->toMail($owner);
    expect($message->subject)->toBe('Your case reminder');
    expect($message->actionUrl)->toBe(route('dashboard'));
    expect(implode(' ', $message->introLines))->toContain('CASE-123', 'Central Court', 'Report due');
    $this->get($message->actionUrl)->assertRedirect(route('login'));
});
test('acknowledgement and snooze leave overdue work visible and are owner scoped', function () {
    $owner = User::factory()->withMfa()->create();
    $case = CaseRecord::factory()->create(['owner_id' => $owner->id]);
    $task = ReportTask::factory()->create(['case_id' => $case->id, 'due_date' => now()->subDay()->toDateString()]);
    $event = ReminderEvent::factory()->create(['case_id' => $case->id, 'subject_id' => $task->id, 'status' => 'Sent', 'sent_at' => now()]);
    $this->actingAs($owner)->patch(route('notifications.update', $event), ['action' => 'snooze', 'hours' => 25])->assertSessionHasErrors('hours');
    $this->patch(route('notifications.update', $event), ['action' => 'snooze', 'hours' => 1])->assertRedirect();
    expect($event->fresh()->snoozed_until)->not->toBeNull();
    $this->patch(route('notifications.update', $event), ['action' => 'acknowledge'])->assertRedirect();
    expect($event->fresh()->acknowledged_at)->not->toBeNull();
    $this->get(route('dashboard'))->assertInertia(fn (Assert $p) => $p->has('overdue', 1));
    $foreign = ReminderEvent::factory()->create(['status' => 'Sent']);
    $this->patch(route('notifications.update', $foreign), ['action' => 'acknowledge'])->assertNotFound();
});

test('failed reminders are reviewable and retry only while their target is current', function () {
    $owner = User::factory()->withMfa()->create();
    $case = CaseRecord::factory()->create(['owner_id' => $owner->id]);
    $task = ReportTask::factory()->create(['case_id' => $case->id]);
    $event = ReminderEvent::factory()->create(['case_id' => $case->id, 'subject_id' => $task->id, 'target_date' => $task->due_date->toDateString(), 'status' => 'Failed', 'failure_category' => 'permanent_provider_failure']);
    $this->actingAs($owner)->get(route('reminder-settings.edit'))->assertInertia(fn (Assert $p) => $p->has('deliveryFailures', 1));
    $this->post(route('notifications.retry', $event))->assertRedirect();
    expect($event->fresh()->status)->toBe('Pending');
    $event->refresh()->update(['status' => 'Failed']);
    $task->update(['status' => 'Submitted']);
    $this->post(route('notifications.retry', $event))->assertRedirect();
    expect($event->fresh()->status)->toBe('Cancelled');
    $foreign = ReminderEvent::factory()->create(['status' => 'Failed']);
    $this->post(route('notifications.retry', $foreign))->assertNotFound();
});
