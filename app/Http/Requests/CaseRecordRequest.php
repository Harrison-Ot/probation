<?php

namespace App\Http\Requests;

use App\Models\CaseRecord;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class CaseRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        if ($case = $this->route('case')) {
            Gate::authorize('update', $case);

            return true;
        }

        return $this->user()->can('create', CaseRecord::class);
    }

    /** @return array<string, array<mixed>|string> */
    public function rules(): array
    {
        $rules = [
            'reference' => ['required', 'string', 'max:80', Rule::unique('cases')->where('owner_id', $this->user()->id)->ignore($this->route('case'))],
            'court_label' => ['required', 'string', 'max:150'],
            'report_type' => ['required', 'string', 'max:80'],
            'assignment_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.now()->timezone('Africa/Nairobi')->toDateString()],
            'priority' => ['required', Rule::in(['Normal', 'High', 'Urgent'])],
            'status' => ['required', Rule::in($this->isMethod('post') ? ['Active'] : ['Active', 'Closed'])],
            'operational_note' => ['nullable', 'string', 'max:2000'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ];
        if ($this->isMethod('post')) {
            $rules['due_date'] = ['nullable', 'required_without:hearing_date', 'date_format:Y-m-d', 'after_or_equal:assignment_date'];
            $rules['hearing_date'] = ['nullable', 'required_without:due_date', 'date_format:Y-m-d', 'after_or_equal:assignment_date'];
            $rules['hearing_time'] = ['nullable', 'date_format:H:i'];
            $rules['deadline_warning_confirmed'] = [Rule::when($this->input('due_date') && $this->input('hearing_date') && $this->input('due_date') > $this->input('hearing_date'), ['required', 'accepted'], ['nullable'])];
        }

        return $rules;
    }
}
