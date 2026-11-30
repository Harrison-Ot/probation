<?php

use App\Models\CaseRecord;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Inertia\Testing\AssertableInertia as Assert;

test('case policy denies foreign reads writes and all hard deletes', function () {
    $owner = User::factory()->create();
    $foreign = User::factory()->create();
    $case = CaseRecord::factory()->create(['owner_id' => $owner->id]);
    expect(Gate::forUser($owner)->allows('view', $case))->toBeTrue();
    expect(Gate::forUser($owner)->allows('update', $case))->toBeTrue();
    expect(Gate::forUser($foreign)->allows('view', $case))->toBeFalse();
    expect(Gate::forUser($foreign)->allows('update', $case))->toBeFalse();
    expect(Gate::forUser($owner)->allows('delete', $case))->toBeFalse();
});

test('search parameters cannot become SQL and owner fields cannot be mass assigned', function () {
    $owner = User::factory()->withMfa()->create();
    $foreign = User::factory()->create();
    $case = CaseRecord::factory()->create(['owner_id' => $owner->id]);
    $this->actingAs($owner)->get(route('cases.index', ['search' => "%' OR 1=1 --"]))->assertInertia(fn (Assert $p) => $p->has('cases.data', 0));
    $this->put(route('cases.update', $case), ['reference' => $case->reference, 'court_label' => $case->court_label, 'report_type' => $case->report_type, 'assignment_date' => $case->assignment_date->toDateString(), 'status' => 'Active', 'priority' => 'Normal', 'owner_id' => $foreign->id, 'archived_at' => now()->toIso8601String()])->assertSessionHasNoErrors();
    expect($case->fresh()->owner_id)->toBe($owner->id);
    expect($case->fresh()->archived_at)->toBeNull();
});

test('initial case payload escapes markup and generic reports omit exception details', function () {
    $owner = User::factory()->withMfa()->create();
    $case = CaseRecord::factory()->create(['owner_id' => $owner->id, 'reference' => '<script>alert("synthetic")</script>']);
    $this->actingAs($owner)->get(route('cases.show', $case))->assertOk()->assertDontSee('<script>alert("synthetic")</script>', false);
    Log::shouldReceive('error')->once()->with('Application exception', ['type' => RuntimeException::class]);
    report(new RuntimeException('Synthetic private data must not be logged'));
});
