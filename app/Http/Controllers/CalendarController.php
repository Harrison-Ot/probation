<?php

namespace App\Http\Controllers;

use App\Models\Hearing;
use App\Models\ReportTask;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CalendarController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $data = $request->validate(['date' => ['nullable', 'date_format:Y-m-d'], 'view' => ['nullable', Rule::in(['month', 'week'])]]);
        $date = CarbonImmutable::parse($data['date'] ?? now()->timezone('Africa/Nairobi')->toDateString(), 'Africa/Nairobi');
        $view = $data['view'] ?? 'month';
        $start = ($view === 'week' ? $date : $date->startOfMonth())->startOfWeek();
        $end = ($view === 'week' ? $date : $date->endOfMonth())->endOfWeek();
        $reports = ReportTask::whereHas('caseRecord', fn ($q) => $q->where('owner_id', $request->user()->id)->whereNull('archived_at')->where('status', 'Active'))->where('status', '!=', 'Submitted')->whereBetween('due_date', [$start->toDateString(), $end->toDateString()])->with('caseRecord:id,reference,court_label')->get()->map(fn ($task) => ['id' => 'report-'.$task->id, 'case_id' => $task->case_id, 'reference' => $task->caseRecord->reference, 'court' => $task->caseRecord->court_label, 'date' => $task->due_date->toDateString(), 'type' => 'Report due', 'time' => null]);
        $hearings = Hearing::whereHas('caseRecord', fn ($q) => $q->where('owner_id', $request->user()->id)->whereNull('archived_at')->where('status', 'Active'))->where('status', 'Scheduled')->whereBetween('scheduled_date', [$start->toDateString(), $end->toDateString()])->with('caseRecord:id,reference,court_label')->get()->map(fn ($hearing) => ['id' => 'hearing-'.$hearing->id, 'case_id' => $hearing->case_id, 'reference' => $hearing->caseRecord->reference, 'court' => $hearing->caseRecord->court_label, 'date' => $hearing->scheduled_date->toDateString(), 'type' => 'Court hearing', 'time' => $hearing->scheduled_time]);

        return Inertia::render('calendar', ['events' => $reports->concat($hearings)->sortBy('date')->values(), 'date' => $date->toDateString(), 'view' => $view, 'start' => $start->toDateString(), 'end' => $end->toDateString()]);
    }
}
