<?php

namespace App\Http\Requests;

use App\Models\Submission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SubmissionReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        $submission = $this->route('submission');
        $user = $this->user();

        return $submission instanceof Submission
            && $user !== null
            && $user->can('review', $submission);
    }

    public function rules(): array
    {
        $submission = $this->route('submission');
        $criteria = $submission instanceof Submission
            ? $submission->participant->challenge->evaluationCriteriaItems()
            : [];
        $rules = [
            'decision' => ['required', Rule::in(['accepted', 'revision_requested', 'rejected'])],
            'overall_score' => ['required', 'integer', 'between:0,100'],
            'feedback' => ['required', 'string', 'max:10000'],
            'strengths' => ['nullable', 'string', 'max:5000'],
            'improvements' => ['nullable', 'string', 'max:5000'],
            'recommendations' => ['nullable', 'string', 'max:5000'],
        ];

        if ($criteria !== []) {
            $rules['criteria_scores'] = ['required', 'array', 'size:'.count($criteria)];

            foreach ($criteria as $index => $criterion) {
                $rules['criteria_scores.'.$index] = ['required', 'integer', 'between:0,5'];
            }
        } else {
            $rules['criteria_scores'] = ['prohibited'];
        }

        return $rules;
    }
}
