<?php

namespace App\Http\Controllers;

use App\Actions\ProcessingHealth;
use App\Models\AuditEvent;
use App\Models\CaseRecord;
use App\Models\Hearing;
use App\Models\ReportTask;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $today = now()->timezone('Africa/Nairobi')->toDateString();
        $week = now()->timezone('Africa/Nairobi')->addDays(7)->toDateString();
        $month = now()->timezone('Africa/Nairobi')->addDays(30)->toDateString();
        $cases = CaseRecord::where('owner_id', $request->user()->id)->whereNull('archived_at')->where('status', 'Active');
        $reports = ReportTask::whereHas('caseRecord', fn ($q) => $q->where('owner_id', $request->user()->id)->whereNull('archived_at')->where('status', 'Active'))->where('status', '!=', 'Submitted')->with('caseRecord:id,reference,court_label,report_type');
        $hearings = Hearing::whereHas('caseRecord', fn ($q) => $q->where('owner_id', $request->user()->id)->whereNull('archived_at')->where('status', 'Active'))->where('status', 'Scheduled')->with('caseRecord:id,reference,court_label,report_type');

        return Inertia::render('dashboard', [
            'overdue' => (clone $reports)->where('due_date', '<', $today)->orderBy('due_date')->get(),
            'dueSoon' => (clone $reports)->whereBetween('due_date', [$today, $week])->orderBy('due_date')->get(),
            'upcomingReports' => (clone $reports)->whereBetween('due_date', [$today, $month])->orderBy('due_date')->get(),
            'upcomingHearings' => (clone $hearings)->whereBetween('scheduled_date', [$today, $month])->orderBy('scheduled_date')->get(),
            'hearingsThisWeek' => (clone $hearings)->whereBetween('scheduled_date', [$today, $week])->count(),
            'missingDeadlines' => (clone $cases)->whereDoesntHave('reportTasks', fn ($q) => $q->where('status', '!=', 'Submitted'))->get(['id', 'reference', 'court_label']),
            'activeCases' => $cases->count(),
            'health' => app(ProcessingHealth::class)->report(),
            'recentChanges' => AuditEvent::whereHas('caseRecord', fn ($q) => $q->where('owner_id', $request->user()->id))->with('caseRecord:id,reference')->orderByDesc('occurred_at')->limit(8)->get(),
        ]);
    }
}
