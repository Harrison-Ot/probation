<?php

namespace App\Http\Controllers;

use App\Actions\GenerateReminders;
use App\Actions\RecordAudit;
use App\Http\Requests\HearingRequest;
use App\Models\CaseRecord;
use App\Models\Hearing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class HearingController extends Controller
{
    public function store(HearingRequest $request, CaseRecord $case): RedirectResponse
    {
        DB::transaction(function () use ($request, $case): void {
            $case = CaseRecord::whereKey($case->id)->lockForUpdate()->firstOrFail();
            abort_if($case->archived_at || $case->hearings()->where('status', 'Scheduled')->exists(), 422, 'Use adjournment to change an existing scheduled hearing.');
            $hearing = $case->hearings()->create(['scheduled_date' => $request->input('scheduled_date'), 'scheduled_time' => $request->input('scheduled_time'), 'status' => 'Scheduled']);
            $case->reportTasks()->whereNull('hearing_id')->where('status', '!=', 'Submitted')->update(['hearing_id' => $hearing->id]);
            RecordAudit::write($request->user()->id, $case, 'hearing.scheduled', 'scheduled_date', null, $hearing->scheduled_date->toDateString(), $request->input('reason'));
        });
        app(GenerateReminders::class)->forCase($case->fresh());

        return to_route('cases.show', $case);
    }

    public function update(HearingRequest $request, CaseRecord $case, Hearing $hearing): RedirectResponse
    {
        abort_unless($hearing->case_id === $case->id, 404);
        DB::transaction(function () use ($request, $case, $hearing): void {
            $case = CaseRecord::whereKey($case->id)->lockForUpdate()->firstOrFail();
            $hearing = $case->hearings()->whereKey($hearing->id)->lockForUpdate()->firstOrFail();
            abort_if($case->archived_at || $hearing->status !== 'Scheduled', 422, 'Only an active scheduled hearing may be changed.');
            $data = $request->validated();
            $hearing->update(['status' => $data['status'], 'outcome_note' => $data['reason']]);
            $case->reminderEvents()->where('subject_type', 'hearing')->where('subject_id', $hearing->id)->whereIn('status', ['Pending', 'Sent'])->update(['status' => 'Cancelled']);
            if ($data['status'] === 'Adjourned') {
                $next = $case->hearings()->create(['scheduled_date' => $data['scheduled_date'], 'scheduled_time' => $data['scheduled_time'] ?? null, 'status' => 'Scheduled', 'supersedes_hearing_id' => $hearing->id]);
                $task = $hearing->reportTasks()->where('status', '!=', 'Submitted')->lockForUpdate()->first();
                if ($task) {
                    RecordAudit::write($request->user()->id, $case, 'report.deadline_changed', 'due_date', $task->due_date->toDateString(), $data['due_date'], $data['reason']);
                    $case->reminderEvents()->where('subject_type', 'report')->where('subject_id', $task->id)->whereIn('status', ['Pending', 'Sent'])->update(['status' => 'Cancelled']);
                    $task->update(['hearing_id' => $next->id, 'due_date' => $data['due_date']]);
                } else {
                    $task = $case->reportTasks()->create(['hearing_id' => $next->id, 'due_date' => $data['due_date'], 'status' => 'Not started']);
                    foreach (['Review assignment', 'Gather required information', 'Draft report', 'Check report', 'Submit report'] as $i => $title) {
                        $task->checklistItems()->create(['title' => $title, 'sort_order' => $i]);
                    }
                }
                RecordAudit::write($request->user()->id, $case, 'hearing.adjourned', 'scheduled_date', $hearing->scheduled_date->toDateString(), $data['scheduled_date'], $data['reason']);
            } else {
                RecordAudit::write($request->user()->id, $case, 'hearing.status_changed', 'status', 'Scheduled', $data['status'], $data['reason']);
            }
        });
        app(GenerateReminders::class)->forCase($case->fresh());

        return to_route('cases.show', $case);
    }
}
