<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'username' => [
                'required',
                'string',
                'alpha_dash',
                'min:3',
                'max:30',
                Rule::unique('users', 'username')->ignore($this->user()->getAuthIdentifier()),
            ],
            'bio' => ['nullable', 'string', 'max:1000'],
            'location' => ['nullable', 'string', 'max:120'],
            'level' => ['required', Rule::in(['beginner', 'junior', 'middle', 'senior', 'expert'])],
            'github_url' => ['nullable', 'url:http,https', 'max:255'],
            'gitlab_url' => ['nullable', 'url:http,https', 'max:255'],
            'linkedin_url' => ['nullable', 'url:http,https', 'max:255'],
            'portfolio_url' => ['nullable', 'url:http,https', 'max:255'],
            'is_public' => ['required', 'boolean'],
            'technology_ids' => ['nullable', 'array', 'max:20'],
            'technology_ids.*' => ['integer', 'distinct', 'exists:technologies,id'],
        ];
    }
}
