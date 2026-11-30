<?php

namespace App\Http\Requests;

use App\Models\CaseRecord;
use App\Models\ReportTask;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ReportTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        Gate::authorize('update', $this->route('case'));

        return true;
    }

    /** @return array<string, array<mixed>|string> */
    public function rules(): array
    {
        $case = $this->route('case');
        if (! $case instanceof CaseRecord) {
            abort(404);
        }
        $task = $this->route('reportTask');
        $hearing = $task instanceof ReportTask ? $task->hearing : $case->hearings()->where('status', 'Scheduled')->latest('scheduled_date')->first();
        $changed = ! ($task instanceof ReportTask) || $task->due_date->toDateString() !== $this->input('due_date');
        $requiresReview = $hearing && $changed && $this->input('due_date') > $hearing->scheduled_date->toDateString();

        return [
            'status' => ['required', Rule::in(['Not started', 'In progress', 'Ready', 'Submitted'])],
            'due_date' => ['required', 'date_format:Y-m-d'],
            'reason' => ['nullable', 'string', 'max:1000'],
            'deadline_warning_confirmed' => [Rule::when($requiresReview, ['required', 'accepted'], ['nullable'])],
            'submission_method' => ['nullable', 'required_if:status,Submitted', 'string', 'max:100'],
            'submitted_at' => ['nullable', 'required_if:status,Submitted', 'date', 'before_or_equal:now'],
        ];
    }
}
