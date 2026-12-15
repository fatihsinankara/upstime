<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GroupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => [
                'nullable', 'string', 'max:255', 'alpha_dash',
                Rule::unique('groups', 'slug')->ignore($this->route('group')),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_visible' => ['sometimes', 'boolean'],
            'is_collapsed' => ['sometimes', 'boolean'],
        ];
    }
}
