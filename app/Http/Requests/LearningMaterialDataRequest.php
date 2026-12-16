<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LearningMaterialDataRequest extends FormRequest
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
        $material = $this->route('material');

        return [
            'category_id' => ['required', 'integer', Rule::exists('learning_categories', 'id')->where('is_active', true)],
            'title' => ['required', 'string', 'max:180'],
            'slug' => ['required', 'string', 'max:255', 'alpha_dash', Rule::unique('learning_materials', 'slug')->ignore($material?->id)],
            'summary' => ['required', 'string', 'max:500'],
            'content' => ['required', 'string', 'max:50000'],
            'type' => ['required', Rule::in(['article', 'video', 'guide', 'lesson', 'external_resource'])],
            'language' => ['required', Rule::in(['uz', 'ru', 'en'])],
            'level' => ['required', Rule::in(['beginner', 'junior', 'middle', 'senior', 'expert'])],
            'tags' => ['nullable', 'array', 'max:20'],
            'tags.*' => ['string', 'max:40'],
            'external_url' => ['nullable', 'required_if:type,video,external_resource', 'url:http,https', 'max:2048'],
            'status' => ['required', Rule::in(['draft', 'published', 'archived'])],
        ];
    }
}
