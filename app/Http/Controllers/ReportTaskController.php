<?php

namespace App\Http\Controllers;

use App\Actions\GenerateReminders;
use App\Actions\RecordAudit;
use App\Http\Requests\ReportTaskRequest;
use App\Models\CaseRecord;
use App\Models\ReportTask;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReportTaskController extends Controller
{
    public function store(ReportTaskRequest $request, CaseRecord $case): RedirectResponse
    {
        abort_if($case->archived_at !== null, 422);
        DB::transaction(function () use ($request, $case): void {
            $case = CaseRecord::whereKey($case->id)->lockForUpdate()->firstOrFail();
            abort_if($case->reportTasks()->where('status', '!=', 'Submitted')->exists(), 422, 'An unfinished report already exists.');
            $task = $case->reportTasks()->create(['due_date' => $request->input('due_date'), 'status' => 'Not started', 'hearing_id' => $case->hearings()->where('status', 'Scheduled')->latest('scheduled_date')->value('id')]);
            foreach (['Review assignment', 'Gather required information', 'Draft report', 'Check report', 'Submit report'] as $i => $title) {
                $task->checklistItems()->create(['title' => $title, 'sort_order' => $i]);
            }
            RecordAudit::write($request->user()->id, $case, 'report.created', 'due_date', null, $task->due_date->toDateString());
        });
        app(GenerateReminders::class)->forCase($case->fresh());

        return to_route('cases.show', $case);
    }

    public function update(ReportTaskRequest $request, CaseRecord $case, ReportTask $reportTask): RedirectResponse
    {
        abort_unless($reportTask->case_id === $case->id, 404);
        DB::transaction(function () use ($request, $case, $reportTask): void {
            $case = CaseRecord::whereKey($case->id)->lockForUpdate()->firstOrFail();
            abort_if($case->archived_at !== null, 422);
            $task = $case->reportTasks()->whereKey($reportTask->id)->lockForUpdate()->firstOrFail();
            $data = $request->validated();
            $reopening = $task->status === 'Submitted' && $data['status'] !== 'Submitted';
            $dateChanged = $task->due_date->toDateString() !== $data['due_date'];
            if (($reopening || $dateChanged) && empty($data['reason'])) {
                throw ValidationException::withMessages(['reason' => 'A reason is required to change a deadline or reopen a submitted report.']);
            }
            if ($task->status === 'Submitted' && ! $reopening && ($dateChanged || $task->submission_method !== ($data['submission_method'] ?? null))) {
                throw ValidationException::withMessages(['reason' => 'Reopen the report before correcting its submission record.']);
            }
            if ($data['status'] === 'Submitted' && ! in_array($task->status, ['Ready', 'Submitted'], true)) {
                throw ValidationException::withMessages(['status' => 'Mark the report Ready before recording submission.']);
            }
            if ($dateChanged) {
                RecordAudit::write($request->user()->id, $case, 'report.deadline_changed', 'due_date', $task->due_date->toDateString(), $data['due_date'], $data['reason']);
            }
            if ($task->status !== $data['status']) {
                RecordAudit::write($request->user()->id, $case, $reopening ? 'report.reopened' : 'report.status_changed', 'status', $task->status, $data['status'], $data['reason'] ?? null);
            }
            $task->update(['status' => $data['status'], 'due_date' => $data['due_date'], 'submitted_at' => $data['status'] === 'Submitted' ? ($task->submitted_at ?? $data['submitted_at']) : null, 'submission_method' => $data['status'] === 'Submitted' ? $data['submission_method'] : null]);
            if ($dateChanged || $data['status'] === 'Submitted' || $reopening) {
                $case->reminderEvents()->where('subject_type', 'report')->where('subject_id', $task->id)->whereIn('status', ['Pending', 'Sent'])->update(['status' => 'Cancelled']);
            }
        });
        app(GenerateReminders::class)->forCase($case->fresh());

        return to_route('cases.show', $case);
    }
}
