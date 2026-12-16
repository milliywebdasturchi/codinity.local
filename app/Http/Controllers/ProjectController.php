<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProjectDataRequest;
use App\Models\Project;
use App\Models\Technology;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ProjectController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'technology' => ['nullable', 'string', 'exists:technologies,slug'],
            'difficulty' => ['nullable', 'in:beginner,junior,middle,senior,expert'],
            'type' => ['nullable', 'in:individual,team'],
            'status' => ['nullable', 'in:open,in_progress,completed'],
        ]);
        $query = Project::query()
            ->discoverable()
            ->with(['author', 'technologies'])
            ->withCount('members');

        if (! empty($filters['q'])) {
            $query->where(function ($query) use ($filters) {
                $query->where('title', 'like', '%'.$filters['q'].'%')
                    ->orWhere('summary', 'like', '%'.$filters['q'].'%');
            });
        }

        if (! empty($filters['technology'])) {
            $query->whereHas('technologies', fn ($query) => $query->where('slug', $filters['technology']));
        }

        foreach (['difficulty', 'type', 'status'] as $filter) {
            if (! empty($filters[$filter])) {
                $query->where($filter, $filters[$filter]);
            }
        }

        return view('projects.index', [
            'projects' => $query->orderByDesc('created_at')->paginate(12)->withQueryString(),
            'technologies' => Technology::whereHas('projects', fn ($query) => $query->discoverable())
                ->orderBy('name')
                ->get(),
            'filters' => $filters,
            'difficulties' => ['beginner', 'junior', 'middle', 'senior', 'expert'],
            'types' => ['individual', 'team'],
        ]);
    }

    public function show(Project $project): View
    {
        abort_if(in_array($project->status, ['draft', 'archived'], true) && ! Auth::user()?->can('viewManagement', $project), 404);

        $project->load(['author', 'technologies', 'members.profile']);
        $user = Auth::user();
        $application = $user?->projectApplications()->where('project_id', $project->id)->first();
        $isMember = $user !== null && $project->members()->where('users.id', $user->id)->exists();
        $applications = null;

        if ($user?->can('manageApplications', $project)) {
            $applications = $project->applications()->with('user')->orderByDesc('created_at')->get();
        }

        return view('projects.show', compact('project', 'application', 'isMember', 'applications'));
    }

    public function create(): View
    {
        $this->authorize('create', Project::class);

        return $this->formView(new Project, 'create');
    }

    public function store(ProjectDataRequest $request): RedirectResponse
    {
        $this->authorize('create', Project::class);

        $validated = $request->validated();
        $technologyIds = $validated['technology_ids'];
        unset($validated['technology_ids']);
        $validated['required_roles'] = $validated['required_roles'] ?? [];
        $validated['author_id'] = $request->user()->id;
        $validated['status'] = 'open';

        $project = DB::transaction(function () use ($validated, $technologyIds) {
            $project = Project::create($validated);
            $project->technologies()->sync($technologyIds);

            return $project;
        });

        return redirect()
            ->route('projects.show', $project)
            ->with('status', __('ui.project_created'));
    }

    public function edit(Project $project): View
    {
        $this->authorize('update', $project);
        $project->load('technologies');

        return $this->formView($project, 'edit');
    }

    public function update(ProjectDataRequest $request, Project $project): RedirectResponse
    {
        $this->authorize('update', $project);

        $validated = $request->validated();
        $technologyIds = $validated['technology_ids'];
        unset($validated['technology_ids']);
        $validated['required_roles'] = $validated['required_roles'] ?? [];

        DB::transaction(function () use ($project, $validated, $technologyIds) {
            $project->update($validated);
            $project->technologies()->sync($technologyIds);
        });

        return back()->with('status', __('ui.project_updated'));
    }

    public function finish(Request $request, Project $project): RedirectResponse
    {
        $this->authorize('manageApplications', $project);

        abort_unless(in_array($project->status, ['open', 'in_progress'], true), 409);

        $validated = $request->validate([
            'outcome' => ['required', 'string', 'max:10000'],
            'final_repository_url' => ['nullable', 'url:http,https', 'max:2048'],
        ]);

        $project->update(array_merge($validated, ['status' => 'completed']));
        $project->members->each(fn ($member) => app(\App\Services\AchievementService::class)->sync($member));

        return back()->with('status', __('ui.project_completed'));
    }

    public function archive(Project $project): RedirectResponse
    {
        $this->authorize('manageApplications', $project);

        abort_unless(in_array($project->status, ['open', 'in_progress', 'completed'], true), 409);

        $project->update(['status' => 'archived']);
        \App\Models\AuditLog::record(request()->user(), 'project.archive', $project);

        return back()->with('status', __('ui.project_archived'));
    }

    private function formView(Project $project, string $mode): View
    {
        return view('projects.form', [
            'project' => $project,
            'mode' => $mode,
            'technologies' => Technology::orderBy('name')->get(),
            'difficulties' => ['beginner', 'junior', 'middle', 'senior', 'expert'],
            'types' => ['individual', 'team'],
            'roles' => Project::REQUIRED_ROLES,
        ]);
    }
}
