<?php

use App\Models\CaseRecord;
use App\Models\Hearing;
use App\Models\ReportTask;
use App\Models\User;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

function syntheticCasePayload(): array
{
    return ['reference' => 'DEMO-001', 'court_label' => 'Example Court', 'report_type' => 'Pre-sentence', 'assignment_date' => '2026-01-01', 'due_date' => '2026-12-10', 'hearing_date' => '2026-12-15', 'priority' => 'High', 'status' => 'Active'];
}

test('owner creates case with report checklist and audit then edits and archives it', function () {
    $owner = User::factory()->withMfa()->create();
    $this->actingAs($owner)->post(route('cases.store'), syntheticCasePayload())->assertSessionHasNoErrors()->assertRedirect();
    $case = CaseRecord::sole();
    expect($case->owner_id)->toBe($owner->id);
    expect($case->reportTasks()->sole()->checklistItems()->count())->toBe(5);
    $this->assertDatabaseHas('audit_events', ['case_id' => $case->id, 'event_type' => 'case.created']);
    $this->put(route('cases.update', $case), [...syntheticCasePayload(), 'priority' => 'Urgent'])->assertRedirect(route('cases.show', $case));
    expect($case->fresh()->priority)->toBe('Urgent');
    $this->post(route('cases.archive', $case))->assertRedirect();
    expect($case->fresh()->archived_at)->not->toBeNull();
    $this->get(route('cases.index'))->assertInertia(fn (Assert $page) => $page->component('cases/index')->has('cases.data', 0));
});

test('case creation requires a deadline and valid date order', function () {
    $owner = User::factory()->withMfa()->create();
    $this->actingAs($owner)->post(route('cases.store'), [...syntheticCasePayload(), 'due_date' => null, 'hearing_date' => null])->assertSessionHasErrors(['due_date', 'hearing_date']);
    $this->post(route('cases.store'), [...syntheticCasePayload(), 'due_date' => '2025-12-01'])->assertSessionHasErrors('due_date');
    $this->post(route('cases.store'), [...syntheticCasePayload(), 'due_date' => '2026-12-20'])->assertSessionHasErrors('deadline_warning_confirmed');
    $this->assertDatabaseCount('cases', 0);
});

test('guessed case urls cannot read or update another owners records', function () {
    $case = CaseRecord::factory()->create();
    $owner = User::factory()->withMfa()->create();
    $this->actingAs($owner)->get(route('cases.show', $case))->assertNotFound();
    $this->put(route('cases.update', $case), syntheticCasePayload())->assertNotFound();
    $this->post(route('cases.archive', $case))->assertNotFound();
});

test('case search is owner scoped and supports court and report status', function () {
    $owner = User::factory()->withMfa()->create();
    $case = CaseRecord::factory()->create(['owner_id' => $owner->id, 'court_label' => 'Example North']);
    ReportTask::factory()->create(['case_id' => $case->id, 'status' => 'Ready']);
    CaseRecord::factory()->create(['court_label' => 'Example North']);
    $this->actingAs($owner)->get(route('cases.index', ['search' => 'North', 'status' => 'Ready']))->assertInertia(fn (Assert $page) => $page->has('cases.data', 1)->where('cases.data.0.id', $case->id));
});

test('assignment date corrections require a reason and retain old and new values', function () {
    $owner = User::factory()->withMfa()->create();
    $case = CaseRecord::factory()->create(['owner_id' => $owner->id, 'assignment_date' => '2026-01-01']);
    $payload = [...syntheticCasePayload(), 'assignment_date' => '2026-01-02'];
    $this->actingAs($owner)->put(route('cases.update', $case), $payload)->assertSessionHasErrors('reason');
    $this->put(route('cases.update', $case), [...$payload, 'reason' => 'Corrected synthetic assignment'])->assertSessionHasNoErrors();
    $this->assertDatabaseHas('audit_events', ['case_id' => $case->id, 'changed_field' => 'assignment_date', 'old_value' => '2026-01-01', 'new_value' => '2026-01-02']);
});

test('deadline window filters use unfinished Nairobi report dates', function (string $window, int $expected) {
    $this->travelTo(CarbonImmutable::parse('2026-11-25 10:00:00', 'UTC'));
    $owner = User::factory()->withMfa()->create();
    foreach ([-1, 3, 20, 50] as $offset) {
        $case = CaseRecord::factory()->create(['owner_id' => $owner->id]);
        ReportTask::factory()->create(['case_id' => $case->id, 'due_date' => now()->timezone('Africa/Nairobi')->addDays($offset)->toDateString()]);
    }
    $this->actingAs($owner)->get(route('cases.index', ['window' => $window]))->assertInertia(fn (Assert $p) => $p->has('cases.data', $expected));
})->with(['overdue' => ['overdue', 1], 'week' => ['7', 1], 'month' => ['30', 2]]);

test('closing a case cannot hide unfinished reports or scheduled hearings', function () {
    $owner = User::factory()->withMfa()->create();
    $case = CaseRecord::factory()->create(['owner_id' => $owner->id, 'assignment_date' => '2026-01-01']);
    $task = ReportTask::factory()->create(['case_id' => $case->id]);
    $payload = [...syntheticCasePayload(), 'reference' => $case->reference, 'status' => 'Closed'];
    $this->actingAs($owner)->put(route('cases.update', $case), $payload)->assertSessionHasErrors('status');
    expect($case->fresh()->status)->toBe('Active');
    $task->update(['status' => 'Submitted', 'submitted_at' => now(), 'submission_method' => 'Synthetic filing']);
    $hearing = Hearing::factory()->create(['case_id' => $case->id]);
    $this->put(route('cases.update', $case), $payload)->assertSessionHasErrors('status');
    $hearing->update(['status' => 'Completed']);
    $this->put(route('cases.update', $case), $payload)->assertSessionHasNoErrors();
    expect($case->fresh()->status)->toBe('Closed');
});
