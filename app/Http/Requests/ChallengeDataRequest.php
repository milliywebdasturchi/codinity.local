<?php

namespace App\Http\Requests;

use App\Models\Challenge;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChallengeDataRequest extends FormRequest
{
    public function authorize(): bool
    {
        if ($this->user() === null) {
            return false;
        }

        $challenge = $this->route('challenge');

        return $challenge instanceof Challenge
            ? $this->user()->can('update', $challenge)
            : $this->user()->can('create', Challenge::class);
    }

    public function rules(): array
    {
        $challenge = $this->route('challenge');
        $challengeId = $challenge instanceof Challenge ? $challenge->id : null;

        $slugRule = Rule::unique('challenges', 'slug');
        if ($challengeId !== null) {
            $slugRule->ignore($challengeId);
        }

        return [
            'title' => ['required', 'string', 'max:180'],
            'slug' => [
                'required',
                'string',
                'alpha_dash',
                'min:3',
                'max:180',
                $slugRule,
            ],
            'category_id' => ['required', 'integer', Rule::exists('challenge_categories', 'id')->where('is_active', true)],
            'summary' => ['required', 'string', 'max:500'],
            'instructions' => ['required', 'string', 'max:30000'],
            'evaluation_criteria' => ['nullable', 'string', 'max:10000'],
            'difficulty' => ['required', Rule::in(['beginner', 'junior', 'middle', 'senior', 'expert'])],
            'estimated_hours' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'format' => ['required', Rule::in(['independent', 'project', 'team'])],
            'is_premium' => ['required', 'boolean'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'technology_ids' => ['required', 'array', 'min:1', 'max:20'],
            'technology_ids.*' => ['required', 'integer', 'distinct', 'exists:technologies,id'],
            'resources' => ['nullable', 'array', 'max:10'],
            'resources.*' => ['nullable', 'url:http,https', 'max:2048'],
        ];
    }
}
