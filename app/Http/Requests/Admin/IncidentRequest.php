<?php

namespace App\Http\Requests\Admin;

use App\Enums\IncidentImpact;
use App\Enums\IncidentStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IncidentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $rules = [
            'title' => ['required', 'string', 'max:255'],
            'impact' => ['required', Rule::enum(IncidentImpact::class)],
            'started_at' => ['required', 'date'],
            'is_public' => ['sometimes', 'boolean'],
            'monitors' => ['nullable', 'array'],
            'monitors.*' => ['integer', 'exists:monitors,id'],
        ];

        // The first timeline entry is only collected when creating.
        if ($this->isMethod('POST')) {
            $rules['status'] = ['required', Rule::enum(IncidentStatus::class)];
            $rules['message'] = ['required', 'string', 'max:5000'];
        }

        return $rules;
    }
}
