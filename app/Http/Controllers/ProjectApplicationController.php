<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\ProjectApplication;
use App\Notifications\ProjectApplicationNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ProjectApplicationController extends Controller
{
    public function store(Request $request, Project $project): RedirectResponse
    {
        $this->authorize('apply', $project);

        $roleOptions = $project->required_roles ?: Project::REQUIRED_ROLES;
        $validated = $request->validate([
            'requested_role' => ['nullable', Rule::in($roleOptions)],
            'message' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($request, $project, $validated) {
            $lockedProject = Project::query()->whereKey($project->id)->lockForUpdate()->firstOrFail();
            abort_unless($lockedProject->isApplicationOpen(), 409);
            abort_if(
                $lockedProject->applications()->where('user_id', $request->user()->id)->exists()
                    || $lockedProject->members()->where('users.id', $request->user()->id)->exists(),
                409
            );

            $lockedProject->applications()->create([
                'user_id' => $request->user()->id,
                'requested_role' => $validated['requested_role'] ?? null,
                'message' => $validated['message'] ?? null,
            ]);
        });

        $project->author->notify(new ProjectApplicationNotification('new_project_application', $project));

        return redirect()
            ->route('projects.show', $project)
            ->with('status', __('ui.project_application_sent'));
    }

    public function accept(Project $project, ProjectApplication $application): RedirectResponse
    {
        $this->authorize('manageApplications', $project);
        $this->ensureApplicationBelongsToProject($project, $application);

        DB::transaction(function () use ($project, $application) {
            $lockedProject = Project::query()->whereKey($project->id)->lockForUpdate()->firstOrFail();
            $lockedApplication = ProjectApplication::query()->whereKey($application->id)->lockForUpdate()->firstOrFail();
            abort_unless($lockedApplication->project_id === $lockedProject->id, 404);
            abort_unless($lockedApplication->status === 'pending', 409);
            abort_unless(in_array($lockedProject->status, ['open', 'in_progress'], true), 409);
            abort_if($lockedProject->members()->count() >= $lockedProject->max_participants, 409);

            $lockedApplication->update([
                'status' => 'accepted',
                'reviewed_by' => request()->user()->id,
                'reviewed_at' => now(),
            ]);
            $lockedProject->members()->syncWithoutDetaching([
                $lockedApplication->user_id => [
                    'role' => $lockedApplication->requested_role,
                    'joined_at' => now(),
                ],
            ]);

            if ($lockedProject->members()->count() >= $lockedProject->max_participants) {
                $lockedProject->update(['status' => 'in_progress']);
            }
        });

        $application->user->notify(new ProjectApplicationNotification('project_application_accepted', $project));

        return back()->with('status', __('ui.project_application_accepted'));
    }

    public function reject(Project $project, ProjectApplication $application): RedirectResponse
    {
        $this->authorize('manageApplications', $project);
        $this->ensureApplicationBelongsToProject($project, $application);

        DB::transaction(function () use ($project, $application) {
            Project::query()->whereKey($project->id)->lockForUpdate()->firstOrFail();
            $lockedApplication = ProjectApplication::query()->whereKey($application->id)->lockForUpdate()->firstOrFail();
            abort_unless($lockedApplication->project_id === $project->id, 404);
            abort_unless($lockedApplication->status === 'pending', 409);

            $lockedApplication->update([
                'status' => 'rejected',
                'reviewed_by' => request()->user()->id,
                'reviewed_at' => now(),
            ]);
        });

        $application->user->notify(new ProjectApplicationNotification('project_application_rejected', $project));

        return back()->with('status', __('ui.project_application_rejected'));
    }

    private function ensureApplicationBelongsToProject(Project $project, ProjectApplication $application): void
    {
        abort_unless($application->project_id === $project->id, 404);
    }
}
