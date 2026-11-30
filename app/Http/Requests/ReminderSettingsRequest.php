<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReminderSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->is_owner;
    }

    protected function prepareForValidation(): void
    {
        foreach (['report_offsets', 'hearing_offsets'] as $field) {
            if (is_string($this->input($field))) {
                $this->merge([$field => array_map('trim', explode(',', $this->input($field)))]);
            }
        }
    }

    /** @return array<string, array<mixed>|string> */
    public function rules(): array
    {
        return ['report_offsets' => ['required', 'array', 'min:1', 'max:12'], 'report_offsets.*' => ['required', 'integer', 'min:1', 'max:60', 'distinct'], 'hearing_offsets' => ['required', 'array', 'min:1', 'max:12'], 'hearing_offsets.*' => ['required', 'integer', 'min:1', 'max:60', 'distinct'], 'preferred_time' => ['required', 'date_format:H:i'], 'quiet_start' => ['required', 'date_format:H:i'], 'quiet_end' => ['required', 'date_format:H:i', 'different:quiet_start'], 'email_enabled' => ['required', 'boolean'], 'snooze_hours' => ['required', 'integer', 'min:1', 'max:24']];
    }
}
