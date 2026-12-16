<?php

namespace App\Http\Requests;

use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProjectDataRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if ($user === null) {
            return false;
        }

        $project = $this->route('project');

        return $project instanceof Project
            ? $user->can('update', $project)
            : $user->can('create', Project::class);
    }

    public function rules(): array
    {
        $project = $this->route('project');
        $projectId = $project instanceof Project ? $project->id : null;
        $memberCount = $project instanceof Project ? $project->members()->count() : 1;
        $slugRule = Rule::unique('projects', 'slug');
        if ($projectId !== null) {
            $slugRule->ignore($projectId);
        }

        $maxParticipantsRules = ['required', 'integer', 'min:'.max(1, $memberCount), 'max:50'];
        if ($this->input('type') === 'individual') {
            $maxParticipantsRules[] = Rule::in([1]);
        }

        // An already expired deadline must not block editing the rest of the project.
        $deadlineRules = ['nullable', 'date'];
        $currentDeadline = $project instanceof Project ? $project->application_deadline?->format('Y-m-d\TH:i') : null;
        if ($currentDeadline === null || $this->input('application_deadline') !== $currentDeadline) {
            $deadlineRules[] = 'after:now';
        }

        return [
            'title' => ['required', 'string', 'max:180'],
            'slug' => ['required', 'string', 'alpha_dash', 'min:3', 'max:180', $slugRule],
            'summary' => ['required', 'string', 'max:500'],
            'description' => ['required', 'string', 'max:30000'],
            'goal' => ['required', 'string', 'max:5000'],
            'expected_outcome' => ['nullable', 'string', 'max:5000'],
            'difficulty' => ['required', Rule::in(['beginner', 'junior', 'middle', 'senior', 'expert'])],
            'type' => ['required', Rule::in(['individual', 'team'])],
            'max_participants' => $maxParticipantsRules,
            'required_roles' => ['nullable', 'array', 'max:6'],
            'required_roles.*' => ['required', 'distinct', Rule::in(Project::REQUIRED_ROLES)],
            'technology_ids' => ['required', 'array', 'min:1', 'max:20'],
            'technology_ids.*' => ['required', 'integer', 'distinct', 'exists:technologies,id'],
            'repository_url' => ['nullable', 'url:http,https', 'max:2048'],
            'application_deadline' => $deadlineRules,
        ];
    }
}
