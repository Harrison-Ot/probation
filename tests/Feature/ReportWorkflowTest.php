<?php

use App\Models\CaseRecord;
use App\Models\Hearing;
use App\Models\ReportTask;
use App\Models\User;

test('overdue report deadline needs a reason to change and submission records method', function () {
    $owner = User::factory()->withMfa()->create();
    $case = CaseRecord::factory()->create(['owner_id' => $owner->id]);
    $task = ReportTask::factory()->create(['case_id' => $case->id, 'due_date' => '2026-01-01', 'status' => 'Ready']);
    $this->actingAs($owner)->patch(route('reports.update', [$case, $task]), ['status' => 'Ready', 'due_date' => '2026-12-01'])->assertSessionHasErrors('reason');
    expect($task->fresh()->due_date->toDateString())->toBe('2026-01-01');
    $this->patch(route('reports.update', [$case, $task]), ['status' => 'Submitted', 'due_date' => '2026-01-01', 'submitted_at' => now()->subMinute()->toIso8601String(), 'submission_method' => 'Official filing'])->assertSessionHasNoErrors()->assertRedirect();
    expect($task->fresh()->submitted_at)->not->toBeNull();
    expect($task->fresh()->submission_method)->toBe('Official filing');
    $this->patch(route('reports.update', [$case, $task]), ['status' => 'In progress', 'due_date' => '2026-01-01'])->assertSessionHasErrors('reason');
    $this->patch(route('reports.update', [$case, $task]), ['status' => 'In progress', 'due_date' => '2026-01-01', 'reason' => 'Synthetic correction'])->assertSessionHasNoErrors();
    expect($task->fresh()->submitted_at)->toBeNull();
    $this->assertDatabaseHas('audit_events', ['case_id' => $case->id, 'event_type' => 'report.reopened', 'old_value' => 'Submitted', 'new_value' => 'In progress']);
});

test('submission requires ready state and method and cross case tasks cannot be changed', function () {
    $owner = User::factory()->withMfa()->create();
    $case = CaseRecord::factory()->create(['owner_id' => $owner->id]);
    $task = ReportTask::factory()->create(['case_id' => $case->id]);
    $this->actingAs($owner)->patch(route('reports.update', [$case, $task]), ['status' => 'Submitted', 'due_date' => $task->due_date->toDateString()])->assertSessionHasErrors(['submission_method', 'submitted_at']);
    $this->patch(route('reports.update', [$case, $task]), ['status' => 'Submitted', 'due_date' => $task->due_date->toDateString(), 'submitted_at' => now()->subMinute()->toIso8601String(), 'submission_method' => 'Official filing'])->assertSessionHasErrors('status');
    $foreign = ReportTask::factory()->create();
    $this->patch(route('reports.update', [$case, $foreign]), ['status' => 'Ready', 'due_date' => '2026-12-01'])->assertNotFound();
});

test('checklist prompts are editable only on unfinished owner reports', function () {
    $owner = User::factory()->withMfa()->create();
    $case = CaseRecord::factory()->create(['owner_id' => $owner->id]);
    $task = ReportTask::factory()->create(['case_id' => $case->id]);
    $this->actingAs($owner)->post(route('checklist.store', [$case, $task]), ['title' => 'Synthetic prompt', 'completed' => false])->assertRedirect();
    $item = $task->checklistItems()->sole();
    $this->patch(route('checklist.update', [$case, $task, $item]), ['title' => 'Updated prompt', 'completed' => true])->assertRedirect();
    expect($item->fresh()->completed_at)->not->toBeNull();
    expect($item->fresh()->title)->toBe('Updated prompt');
    $task->update(['status' => 'Submitted', 'submitted_at' => now(), 'submission_method' => 'Filed']);
    $this->patch(route('checklist.update', [$case, $task, $item]), ['title' => 'Changed', 'completed' => false])->assertUnprocessable();
});

test('changing a preparation deadline beyond its hearing requires explicit acknowledgement', function () {
    $owner = User::factory()->withMfa()->create();
    $case = CaseRecord::factory()->create(['owner_id' => $owner->id]);
    $hearing = Hearing::factory()->create(['case_id' => $case->id, 'scheduled_date' => '2026-12-10']);
    $task = ReportTask::factory()->create(['case_id' => $case->id, 'hearing_id' => $hearing->id, 'due_date' => '2026-12-07']);
    $data = ['status' => 'In progress', 'due_date' => '2026-12-11', 'reason' => 'Synthetic reviewed exception'];
    $this->actingAs($owner)->patch(route('reports.update', [$case, $task]), $data)->assertSessionHasErrors('deadline_warning_confirmed');
    $this->patch(route('reports.update', [$case, $task]), [...$data, 'deadline_warning_confirmed' => true])->assertSessionHasNoErrors();
    expect($task->fresh()->due_date->toDateString())->toBe('2026-12-11');
});
