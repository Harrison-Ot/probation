<?php

namespace App\Http\Controllers;

use App\Http\Requests\ChecklistItemRequest;
use App\Models\CaseRecord;
use App\Models\ChecklistItem;
use App\Models\ReportTask;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class ChecklistItemController extends Controller
{
    public function store(ChecklistItemRequest $request, CaseRecord $case, ReportTask $reportTask): RedirectResponse
    {
        $this->save($request, $case, $reportTask, null);

        return back();
    }

    public function update(ChecklistItemRequest $request, CaseRecord $case, ReportTask $reportTask, ChecklistItem $checklistItem): RedirectResponse
    {
        abort_unless($checklistItem->report_task_id === $reportTask->id, 404);
        $this->save($request, $case, $reportTask, $checklistItem);

        return back();
    }

    private function save(ChecklistItemRequest $request, CaseRecord $case, ReportTask $reportTask, ?ChecklistItem $item): void
    {
        abort_unless($reportTask->case_id === $case->id, 404);
        DB::transaction(function () use ($request, $case, $reportTask, $item): void {
            $case = CaseRecord::whereKey($case->id)->lockForUpdate()->firstOrFail();
            $task = $case->reportTasks()->whereKey($reportTask->id)->lockForUpdate()->firstOrFail();
            abort_if($case->archived_at || $task->status === 'Submitted', 422, 'Reopen the report to edit its checklist.');
            $data = ['title' => $request->input('title'), 'completed_at' => $request->boolean('completed') ? ($item->completed_at ?? now()) : null, 'sort_order' => $request->input('sort_order', 0)];
            if ($item) {
                $item->update($data);
            } else {
                $task->checklistItems()->create($data);
            }
        });
    }
}
