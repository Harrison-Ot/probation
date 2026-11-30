<?php

namespace App\Http\Controllers;

use App\Actions\GenerateReminders;
use App\Actions\RecordAudit;
use App\Http\Requests\CaseRecordRequest;
use App\Models\CaseRecord;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class CaseRecordController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', CaseRecord::class);
        $filters = $request->validate(['search' => ['nullable', 'string', 'max:150'], 'status' => ['nullable', Rule::in(['Not started', 'In progress', 'Ready', 'Submitted'])], 'archived' => ['nullable', 'in:0,1'], 'window' => ['nullable', Rule::in(['overdue', '7', '30'])]]);
        $query = CaseRecord::where('owner_id', $request->user()->id)->with(['reportTasks' => fn ($q) => $q->orderBy('due_date'), 'hearings' => fn ($q) => $q->where('status', 'Scheduled')->orderBy('scheduled_date')]);
        $query->when($request->boolean('archived'), fn ($q) => $q->whereNotNull('archived_at'), fn ($q) => $q->whereNull('archived_at'));
        if ($search = $filters['search'] ?? null) {
            $query->where(fn ($q) => $q->whereLike('reference', '%'.$search.'%')->orWhereLike('court_label', '%'.$search.'%'));
        }
        if ($status = $filters['status'] ?? null) {
            $query->whereHas('reportTasks', fn ($q) => $q->where('status', $status));
        }

        if ($window = $filters['window'] ?? null) {
            $today = now()->timezone('Africa/Nairobi')->toDateString();
            $query->whereHas('reportTasks', function ($q) use ($window, $today): void {
                $q->where('status', '!=', 'Submitted');
                if ($window === 'overdue') {
                    $q->where('due_date', '<', $today);
                } else {
                    $q->whereBetween('due_date', [$today, now()->timezone('Africa/Nairobi')->addDays((int) $window)->toDateString()]);
                }
            });
        }

        return Inertia::render('cases/index', ['cases' => $query->orderByDesc('id')->paginate(15)->withQueryString(), 'filters' => $filters]);
    }

    public function create(): Response
    {
        Gate::authorize('create', CaseRecord::class);

        return Inertia::render('cases/form', ['caseRecord' => null]);
    }

    public function store(CaseRecordRequest $request): RedirectResponse
    {
        $case = DB::transaction(function () use ($request): CaseRecord {
            $case = new CaseRecord($request->safe()->only(['reference', 'court_label', 'report_type', 'assignment_date', 'priority', 'status', 'operational_note']));
            $case->owner_id = $request->user()->id;
            $case->save();
            $hearing = $request->filled('hearing_date') ? $case->hearings()->create(['scheduled_date' => $request->input('hearing_date'), 'scheduled_time' => $request->input('hearing_time'), 'status' => 'Scheduled']) : null;
            if ($request->filled('due_date')) {
                $task = $case->reportTasks()->create(['hearing_id' => $hearing?->id, 'due_date' => $request->input('due_date'), 'status' => 'Not started']);
                foreach (['Review assignment', 'Gather required information', 'Draft report', 'Check report', 'Submit report'] as $index => $title) {
                    $task->checklistItems()->create(['title' => $title, 'sort_order' => $index]);
                }
            }
            RecordAudit::write($request->user()->id, $case, 'case.created');

            return $case;
        });
        app(GenerateReminders::class)->forCase($case->fresh());

        return to_route('cases.show', $case);
    }

    public function show(Request $request, CaseRecord $case): Response
    {
        Gate::authorize('view', $case);

        return Inertia::render('cases/show', ['caseRecord' => $case->load(['hearings' => fn ($q) => $q->orderByDesc('scheduled_date'), 'reportTasks.checklistItems' => fn ($q) => $q->orderBy('sort_order'), 'auditEvents' => fn ($q) => $q->orderByDesc('occurred_at')])]);
    }

    public function edit(CaseRecord $case): Response
    {
        Gate::authorize('update', $case);

        return Inertia::render('cases/form', ['caseRecord' => $case]);
    }

    public function update(CaseRecordRequest $request, CaseRecord $case): RedirectResponse
    {
        DB::transaction(function () use ($request, $case): void {
            $case = CaseRecord::whereKey($case->id)->lockForUpdate()->firstOrFail();
            if ($request->input('status') === 'Closed' && ($case->reportTasks()->where('status', '!=', 'Submitted')->exists() || $case->hearings()->where('status', 'Scheduled')->exists())) {
                throw ValidationException::withMessages(['status' => 'Submit unfinished reports and resolve scheduled hearings before closing the case.']);
            }
            if ($case->assignment_date->toDateString() !== $request->input('assignment_date')) {
                if (! $request->filled('reason')) {
                    throw ValidationException::withMessages(['reason' => 'A reason is required to correct the assignment date.']);
                }
                RecordAudit::write($request->user()->id, $case, 'case.assignment_corrected', 'assignment_date', $case->assignment_date->toDateString(), $request->input('assignment_date'), $request->input('reason'));
            }
            $case->update($request->safe()->only(['reference', 'court_label', 'report_type', 'assignment_date', 'priority', 'status', 'operational_note']));
            RecordAudit::write($request->user()->id, $case, 'case.updated');
        });
        app(GenerateReminders::class)->forCase($case->fresh());

        return to_route('cases.show', $case);
    }

    public function archive(Request $request, CaseRecord $case): RedirectResponse
    {
        Gate::authorize('update', $case);
        DB::transaction(function () use ($request, $case): void {
            $case->update(['archived_at' => $case->archived_at ? null : now()]);
            $case->reminderEvents()->where('status', 'Pending')->update(['status' => 'Cancelled']);
            RecordAudit::write($request->user()->id, $case, $case->archived_at ? 'case.archived' : 'case.restored');
        });
        app(GenerateReminders::class)->forCase($case->fresh());

        return to_route('cases.show', $case);
    }
}
