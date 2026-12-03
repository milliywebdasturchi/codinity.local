<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InterviewQuestionDataRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('tags'))) {
            $this->merge([
                'tags' => array_values(array_filter(array_map(
                    'trim',
                    preg_split('/[,\r\n]+/', $this->input('tags')) ?: []
                ))),
            ]);
        }
    }

    public function rules(): array
    {
        $question = $this->route('question');

        return [
            'category_id' => ['required', 'integer', Rule::exists('interview_categories', 'id')->where('is_active', true)],
            'slug' => ['required', 'string', 'max:255', 'alpha_dash', Rule::unique('interview_questions', 'slug')->ignore($question?->id)],
            'question' => ['required', 'string', 'max:5000'],
            'answer' => ['required', 'string', 'max:20000'],
            'explanation' => ['nullable', 'string', 'max:20000'],
            'difficulty' => ['required', Rule::in(['beginner', 'junior', 'middle', 'senior', 'expert'])],
            'tags' => ['nullable', 'array', 'max:20'],
            'tags.*' => ['string', 'max:40'],
            'status' => ['required', Rule::in(['draft', 'published', 'archived'])],
        ];
    }
}
