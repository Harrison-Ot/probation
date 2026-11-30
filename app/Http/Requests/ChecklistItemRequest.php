<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class ChecklistItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        Gate::authorize('update', $this->route('case'));

        return true;
    }

    /** @return array<string, array<mixed>|string> */
    public function rules(): array
    {
        return ['title' => ['required', 'string', 'max:150'], 'completed' => ['required', 'boolean'], 'sort_order' => ['nullable', 'integer', 'min:0', 'max:100']];
    }
}
