<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'site_name' => ['required', 'string', 'max:100'],
            'site_description' => ['nullable', 'string', 'max:500'],
            'logo_url' => ['nullable', 'string', 'max:2048', 'url:http,https'],
            'accent_color' => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'footer_text' => ['nullable', 'string', 'max:500'],
            'default_locale' => ['required', Rule::in(array_keys(config('upstime.locales')))],
            'support_url' => ['nullable', 'string', 'max:2048', 'url:http,https'],
        ];
    }
}
