<?php

namespace App\Http\Requests;

use App\Models\Challenge;
use App\Models\ChallengeLanguage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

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
            'format' => ['nullable', Rule::in(['independent', 'project', 'team'])],
            'time_limit_ms' => ['nullable', 'integer', 'between:200,15000'],
            'memory_limit_kb' => ['nullable', 'integer', 'between:16000,512000'],
            'is_premium' => ['required', 'boolean'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'technology_ids' => ['required', 'array', 'min:1', 'max:20'],
            'technology_ids.*' => ['required', 'integer', 'distinct', 'exists:technologies,id'],
            'resources' => ['nullable', 'array', 'max:10'],
            'resources.*' => ['nullable', 'url:http,https', 'max:2048'],
            'languages' => ['nullable', 'array'],
            'languages.*' => ['array'],
            'languages.*.starter_code' => ['nullable', 'string', 'max:30000'],
            'languages.*.driver_code' => ['nullable', 'string', 'max:60000'],
            'tests' => ['nullable', 'array', 'max:60'],
            'tests.*.input' => ['nullable', 'string', 'max:20000'],
            'tests.*.expected_output' => ['nullable', 'string', 'max:20000'],
            'tests.*.is_sample' => ['nullable', 'boolean'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            foreach ((array) $this->input('languages', []) as $key => $row) {
                if (! array_key_exists($key, config('codinity.languages'))) {
                    $validator->errors()->add('languages', __('ui.judge_language_unavailable'));

                    continue;
                }

                $driver = (string) ($row['driver_code'] ?? '');
                if ($driver !== '' && ! str_contains($driver, ChallengeLanguage::PLACEHOLDER)) {
                    $validator->errors()->add('languages.'.$key.'.driver_code', __('ui.challenge_driver_placeholder_missing', ['language' => config('codinity.languages.'.$key.'.label')]));
                }
                if ($driver === '' && filled($row['starter_code'] ?? null)) {
                    $validator->errors()->add('languages.'.$key.'.driver_code', __('ui.challenge_driver_placeholder_missing', ['language' => config('codinity.languages.'.$key.'.label')]));
                }
            }
        });
    }

    /** Language rows with both a starter and a driver, keyed by language. @return array<string, array{starter_code: string, driver_code: string}> */
    public function languageRows(): array
    {
        return collect((array) $this->validated('languages', []))
            ->filter(fn ($row) => filled($row['driver_code'] ?? null))
            ->map(fn ($row) => [
                'starter_code' => (string) ($row['starter_code'] ?? ''),
                'driver_code' => (string) $row['driver_code'],
            ])
            ->all();
    }

    /** Test rows that have an expected output, in the order entered. @return array<int, array<string, mixed>> */
    public function testRows(): array
    {
        return collect((array) $this->validated('tests', []))
            ->filter(fn ($row) => filled($row['expected_output'] ?? null))
            ->values()
            ->map(fn ($row, $index) => [
                'input' => (string) ($row['input'] ?? ''),
                'expected_output' => (string) $row['expected_output'],
                'is_sample' => (bool) ($row['is_sample'] ?? false),
                'position' => $index + 1,
            ])
            ->all();
    }
}
