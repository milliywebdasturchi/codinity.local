<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class SubmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'repository_url' => ['required', 'string', 'url:http,https', 'max:2048'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $url = $this->input('repository_url');

            if (! is_string($url) || $url === '') {
                return;
            }

            $host = strtolower((string) parse_url($url, PHP_URL_HOST));
            $path = trim((string) parse_url($url, PHP_URL_PATH), '/');
            $pathSegments = array_filter(explode('/', $path), fn ($segment) => $segment !== '');

            if (! in_array($host, ['github.com', 'www.github.com', 'gitlab.com', 'www.gitlab.com'], true) || count($pathSegments) < 2) {
                $validator->errors()->add('repository_url', __('ui.repository_link_invalid'));
            }
        });
    }
}
