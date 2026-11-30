<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class HearingRequest extends FormRequest
{
    public function authorize(): bool
    {
        Gate::authorize('update', $this->route('case'));

        return true;
    }

    /** @return array<string, array<mixed>|string> */
    public function rules(): array
    {
        if ($this->isMethod('post')) {
            return ['scheduled_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.now()->timezone('Africa/Nairobi')->toDateString()], 'scheduled_time' => ['nullable', 'date_format:H:i'], 'reason' => ['required', 'string', 'max:1000']];
        }

        return [
            'status' => ['required', Rule::in(['Adjourned', 'Completed', 'Cancelled'])],
            'reason' => ['required', 'string', 'max:1000'],
            'scheduled_date' => ['required_if:status,Adjourned', 'nullable', 'date_format:Y-m-d', 'after_or_equal:'.now()->timezone('Africa/Nairobi')->toDateString()],
            'scheduled_time' => ['nullable', 'date_format:H:i'],
            'due_date' => ['required_if:status,Adjourned', 'nullable', 'date_format:Y-m-d', 'after_or_equal:'.now()->timezone('Africa/Nairobi')->toDateString(), 'before_or_equal:scheduled_date'],
            'deadline_reviewed' => [Rule::when($this->input('status') === 'Adjourned', ['required', 'accepted'], ['nullable'])],
        ];
    }
}
