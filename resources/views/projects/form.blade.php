@extends('layouts.app')

@section('title', $mode === 'create' ? __('ui.create_project') : __('ui.edit_project'))

@section('content')
    <section class="container-page py-8"><div class="mx-auto max-w-4xl">
        <a href="{{ $mode === 'create' ? route('projects.index') : route('projects.show', $project) }}" class="text-sm font-medium text-slate-600 hover:text-slate-900">← {{ __('ui.cancel') }}</a>
        <div class="page-head mt-5">
            <span class="eyebrow">{{ __('ui.nav_projects') }}</span>
            <h1 class="mt-3 text-3xl font-semibold text-slate-900">{{ $mode === 'create' ? __('ui.create_project') : __('ui.edit_project') }}</h1>
        </div>

        <form method="POST" action="{{ $mode === 'create' ? route('projects.store') : route('projects.update', $project) }}" class="mt-8 space-y-6 card sm:p-8">
            @csrf
            @if ($mode === 'edit')
                @method('PUT')
            @endif
            <div class="grid gap-5 sm:grid-cols-2">
                <label class="block text-sm font-medium text-slate-700 sm:col-span-2">{{ __('ui.project_name') }}
                    <input type="text" name="title" value="{{ old('title', $project->title) }}" required maxlength="180" class="form-input mt-2 text-sm">
                </label>
                <label class="block text-sm font-medium text-slate-700 sm:col-span-2">{{ __('ui.project_slug') }}
                    <input type="text" name="slug" value="{{ old('slug', $project->slug) }}" required maxlength="180" pattern="[A-Za-z0-9_-]+" class="form-input mt-2 text-sm">
                </label>
                <label class="block text-sm font-medium text-slate-700">{{ __('ui.difficulty') }}
                    <select name="difficulty" required class="form-input mt-2 text-sm">
                        @foreach ($difficulties as $difficulty)
                            <option value="{{ $difficulty }}" @selected(old('difficulty', $project->difficulty ?: 'beginner') === $difficulty)>{{ __('ui.level_'.$difficulty) }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block text-sm font-medium text-slate-700">{{ __('ui.project_type') }}
                    <select name="type" required class="form-input mt-2 text-sm">
                        @foreach ($types as $type)
                            <option value="{{ $type }}" @selected(old('type', $project->type ?: 'team') === $type)>{{ __('ui.project_type_'.$type) }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block text-sm font-medium text-slate-700">{{ __('ui.max_participants') }}
                    <input type="number" name="max_participants" value="{{ old('max_participants', $project->max_participants ?: 4) }}" required min="1" max="50" class="form-input mt-2 text-sm">
                </label>
                <label class="block text-sm font-medium text-slate-700">{{ __('ui.application_deadline') }}
                    <input type="datetime-local" name="application_deadline" value="{{ old('application_deadline', $project->application_deadline?->format('Y-m-d\TH:i')) }}" class="form-input mt-2 text-sm">
                </label>
            </div>

            <label class="block text-sm font-medium text-slate-700">{{ __('ui.project_summary') }}
                <textarea name="summary" rows="3" required maxlength="500" class="form-input mt-2 text-sm">{{ old('summary', $project->summary) }}</textarea>
            </label>
            <label class="block text-sm font-medium text-slate-700">{{ __('ui.project_description') }}
                <textarea name="description" rows="8" required maxlength="30000" class="form-input mt-2 text-sm">{{ old('description', $project->description) }}</textarea>
            </label>
            <label class="block text-sm font-medium text-slate-700">{{ __('ui.project_goal') }}
                <textarea name="goal" rows="4" required maxlength="5000" class="form-input mt-2 text-sm">{{ old('goal', $project->goal) }}</textarea>
            </label>
            <label class="block text-sm font-medium text-slate-700">{{ __('ui.expected_outcome') }}
                <textarea name="expected_outcome" rows="3" maxlength="5000" class="form-input mt-2 text-sm">{{ old('expected_outcome', $project->expected_outcome) }}</textarea>
            </label>
            <label class="block text-sm font-medium text-slate-700">{{ __('ui.project_repository') }}
                <input type="url" name="repository_url" value="{{ old('repository_url', $project->repository_url) }}" maxlength="2048" placeholder="https://github.com/owner/project" class="form-input mt-2 text-sm">
            </label>

            <fieldset>
                <legend class="text-sm font-medium text-slate-700">{{ __('ui.technologies') }}</legend>
                <div class="mt-3 grid gap-2 sm:grid-cols-3">
                    @php($selectedTechnologyIds = collect(old('technology_ids', $project->technologies->modelKeys()))->map(fn ($id) => (int) $id)->all())
                    @foreach ($technologies as $technology)
                        <label class="flex items-center gap-2 text-sm text-slate-700">
                            <input type="checkbox" name="technology_ids[]" value="{{ $technology->id }}" @checked(in_array($technology->id, $selectedTechnologyIds, true)) class="rounded border-stone-300 bg-white text-stone-900 focus:ring-stone-400">
                            <span>{{ $technology->name }}</span>
                        </label>
                    @endforeach
                </div>
            </fieldset>

            <fieldset>
                <legend class="text-sm font-medium text-slate-700">{{ __('ui.required_roles') }}</legend>
                <div class="mt-3 grid gap-2 sm:grid-cols-3">
                    @php($selectedRoles = (array) old('required_roles', $project->required_roles ?? []))
                    @foreach ($roles as $role)
                        <label class="flex items-center gap-2 text-sm text-slate-700">
                            <input type="checkbox" name="required_roles[]" value="{{ $role }}" @checked(in_array($role, $selectedRoles, true)) class="rounded border-stone-300 bg-white text-stone-900 focus:ring-stone-400">
                            <span>{{ __('ui.project_role_'.$role) }}</span>
                        </label>
                    @endforeach
                </div>
            </fieldset>

            @include('auth.partials.form-errors')
            <div class="flex flex-col gap-3 border-t border-slate-200 pt-5 sm:flex-row sm:justify-end">
                <a href="{{ $mode === 'create' ? route('projects.index') : route('projects.show', $project) }}" class="btn-secondary">{{ __('ui.cancel') }}</a>
                <button type="submit" class="btn-primary">{{ $mode === 'create' ? __('ui.create_project') : __('ui.save_project') }}</button>
            </div>
        </form>
    </div>
    </section>
@endsection
