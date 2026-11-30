<?php

use App\Models\CaseRecord;
use App\Models\Hearing;
use App\Models\ReportTask;
use App\Models\User;

test('adjournment preserves hearing history and explicitly changes report deadline', function () {
    $this->travelTo(now()->setDate(2026, 11, 25));
    $owner = User::factory()->withMfa()->create();
    $case = CaseRecord::factory()->create(['owner_id' => $owner->id]);
    $hearing = Hearing::factory()->create(['case_id' => $case->id, 'scheduled_date' => '2026-12-01']);
    $task = ReportTask::factory()->create(['case_id' => $case->id, 'hearing_id' => $hearing->id, 'due_date' => '2026-11-30']);
    $data = ['status' => 'Adjourned', 'reason' => 'Synthetic schedule change', 'scheduled_date' => '2026-12-15', 'due_date' => '2026-12-10', 'deadline_reviewed' => true];
    $this->actingAs($owner)->patch(route('hearings.update', [$case, $hearing]), $data)->assertSessionHasNoErrors()->assertRedirect();
    expect($hearing->fresh()->status)->toBe('Adjourned');
    expect($hearing->fresh()->scheduled_date->toDateString())->toBe('2026-12-01');
    expect($task->fresh()->due_date->toDateString())->toBe('2026-12-10');
    $this->assertDatabaseHas('hearings', ['supersedes_hearing_id' => $hearing->id, 'scheduled_date' => '2026-12-15']);
    $this->assertDatabaseHas('audit_events', ['case_id' => $case->id, 'changed_field' => 'due_date', 'old_value' => '2026-11-30', 'new_value' => '2026-12-10']);
});

test('adjournment rejects unreviewed deadline and cross case hearing ids', function () {
    $owner = User::factory()->withMfa()->create();
    $case = CaseRecord::factory()->create(['owner_id' => $owner->id]);
    $hearing = Hearing::factory()->create(['case_id' => $case->id]);
    $this->actingAs($owner)->patch(route('hearings.update', [$case, $hearing]), ['status' => 'Adjourned', 'reason' => 'Change'])->assertSessionHasErrors(['due_date', 'scheduled_date', 'deadline_reviewed']);
    $other = Hearing::factory()->create();
    $this->patch(route('hearings.update', [$case, $other]), ['status' => 'Completed', 'reason' => 'Done'])->assertNotFound();
    expect($hearing->fresh()->status)->toBe('Scheduled');
});

test('a later first hearing attaches the existing report without replacing its deadline', function () {
    $owner = User::factory()->withMfa()->create();
    $case = CaseRecord::factory()->create(['owner_id' => $owner->id]);
    $task = ReportTask::factory()->create(['case_id' => $case->id]);
    $date = now()->timezone('Africa/Nairobi')->addDays(14)->toDateString();
    $this->actingAs($owner)->post(route('hearings.store', $case), ['scheduled_date' => $date, 'reason' => 'Synthetic first listing'])->assertSessionHasNoErrors()->assertRedirect();
    $hearing = $case->hearings()->sole();
    expect($task->fresh()->hearing_id)->toBe($hearing->id);
    expect($task->fresh()->due_date->toDateString())->toBe($task->due_date->toDateString());
    $this->assertDatabaseHas('audit_events', ['case_id' => $case->id, 'event_type' => 'hearing.scheduled', 'new_value' => $date]);
    $this->post(route('hearings.store', $case), ['scheduled_date' => $date, 'reason' => 'Duplicate'])->assertUnprocessable();
    expect($case->hearings()->count())->toBe(1);
});
