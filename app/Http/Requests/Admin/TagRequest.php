<?php

namespace App\Http\Requests\Admin;

use App\Enums\TagColor;
use App\Models\Tag;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TagRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $current = $this->route('tag');

        return [
            'name' => [
                'required', 'string', 'max:50',
                // Case-insensitive uniqueness, portable across SQLite and Postgres.
                function (string $attribute, mixed $value, Closure $fail) use ($current) {
                    $taken = Tag::query()
                        ->whereRaw('lower(name) = ?', [mb_strtolower(trim((string) $value))])
                        ->when($current, fn ($query) => $query->whereKeyNot($current->getKey()))
                        ->exists();

                    if ($taken) {
                        $fail(__('validation.unique', ['attribute' => __('validation.attributes.name')]));
                    }
                },
            ],
            'color' => ['required', Rule::enum(TagColor::class)],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('name'))) {
            $this->merge(['name' => trim($this->input('name'))]);
        }
    }
}
