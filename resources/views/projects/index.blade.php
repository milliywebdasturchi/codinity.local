@extends('layouts.app')

@section('title', __('ui.projects_title'))

@section('content')
    <section class="mx-auto max-w-7xl px-5 py-12 lg:px-8">
        <div class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <span class="text-sm font-bold uppercase tracking-[.18em] text-blue-300">{{ __('ui.projects_eyebrow') }}</span>
                <h1 class="mt-3 text-3xl font-extrabold text-white sm:text-4xl">{{ __('ui.projects_title') }}</h1>
                <p class="mt-3 max-w-2xl text-slate-400">{{ __('ui.projects_intro') }}</p>
            </div>
            @auth
                @if (Auth::user()->hasVerifiedEmail())
                <a href="{{ route('projects.create') }}" class="rounded-xl bg-codinity-blue px-5 py-3 text-center text-sm font-bold text-white transition hover:brightness-110">{{ __('ui.create_project') }}</a>
                @endif
            @endauth
        </div>

        <form method="GET" action="{{ route('projects.index') }}" class="mt-8 grid gap-4 rounded-2xl border border-white/10 bg-slate-900/70 p-5 md:grid-cols-2 xl:grid-cols-6">
            <label class="block text-sm font-medium text-slate-300">{{ __('ui.search') }}
                <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="100" class="form-input mt-2 text-sm" placeholder="{{ __('ui.search_projects') }}">
            </label>
            <label class="block text-sm font-medium text-slate-300">{{ __('ui.technology') }}
                <select name="technology" class="form-input mt-2 text-sm">
                    <option value="">{{ __('ui.all_technologies') }}</option>
                    @foreach ($technologies as $technology)
                        <option value="{{ $technology->slug }}" @selected(($filters['technology'] ?? '') === $technology->slug)>{{ $technology->name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block text-sm font-medium text-slate-300">{{ __('ui.difficulty') }}
                <select name="difficulty" class="form-input mt-2 text-sm">
                    <option value="">{{ __('ui.any_difficulty') }}</option>
                    @foreach ($difficulties as $difficulty)
                        <option value="{{ $difficulty }}" @selected(($filters['difficulty'] ?? '') === $difficulty)>{{ __('ui.level_'.$difficulty) }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block text-sm font-medium text-slate-300">{{ __('ui.project_type') }}
                <select name="type" class="form-input mt-2 text-sm">
                    <option value="">{{ __('ui.all_project_types') }}</option>
                    @foreach ($types as $type)
                        <option value="{{ $type }}" @selected(($filters['type'] ?? '') === $type)>{{ __('ui.project_type_'.$type) }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block text-sm font-medium text-slate-300">{{ __('ui.challenge_status') }}
                <select name="status" class="form-input mt-2 text-sm">
                    <option value="">{{ __('ui.all_project_statuses') }}</option>
                    @foreach (['open', 'in_progress', 'completed'] as $status)
                        <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ __('ui.project_status_'.$status) }}</option>
                    @endforeach
                </select>
            </label>
            <div class="flex items-end gap-3">
                <button type="submit" class="rounded-xl bg-codinity-blue px-5 py-3 text-sm font-bold text-white transition hover:brightness-110">{{ __('ui.apply_filters') }}</button>
                <a href="{{ route('projects.index') }}" class="rounded-xl border border-white/10 px-4 py-3 text-sm font-semibold text-slate-300 transition hover:bg-white/5">{{ __('ui.clear_filters') }}</a>
            </div>
        </form>

        <p class="mt-6 text-sm text-slate-500">{{ __('ui.project_results', ['count' => $projects->total()]) }}</p>
        <div class="mt-4 grid gap-5 lg:grid-cols-2">
            @forelse ($projects as $project)
                <article class="flex flex-col rounded-2xl border border-white/10 bg-slate-900/70 p-6">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="rounded-full border border-blue-400/20 bg-blue-400/10 px-3 py-1 text-xs font-semibold text-blue-200">{{ __('ui.project_status_'.$project->status) }}</span>
                        <span class="rounded-full border border-white/10 px-3 py-1 text-xs text-slate-300">{{ __('ui.project_type_'.$project->type) }}</span>
                        <span class="text-xs text-slate-500">{{ __('ui.level_'.$project->difficulty) }}</span>
                    </div>
                    <h2 class="mt-4 text-xl font-bold text-white">{{ $project->title }}</h2>
                    <p class="mt-2 text-sm leading-6 text-slate-400">{{ $project->summary }}</p>
                    <div class="mt-4 flex flex-wrap gap-2">
                        @foreach ($project->technologies as $technology)
                            <span class="rounded-md bg-slate-950/70 px-2.5 py-1 text-xs text-slate-400">{{ $technology->name }}</span>
                        @endforeach
                    </div>
                    <div class="mt-5 flex flex-wrap justify-between gap-3 border-t border-white/10 pt-4 text-xs text-slate-500">
                        <span>{{ __('ui.project_members_count', ['current' => $project->members_count, 'max' => $project->max_participants]) }}</span>
                        <span>{{ __('ui.project_author') }}: {{ $project->author->username ?: $project->author->name }}</span>
                    </div>
                    <a href="{{ route('projects.show', $project) }}" class="mt-5 inline-flex justify-center rounded-xl border border-white/10 px-4 py-2.5 text-sm font-semibold text-slate-200 transition hover:bg-white/5">{{ __('ui.view_project') }}</a>
                </article>
            @empty
                <div class="rounded-2xl border border-dashed border-white/15 bg-slate-900/40 px-6 py-12 text-center lg:col-span-2">
                    <h2 class="text-lg font-bold text-white">{{ __('ui.no_projects') }}</h2>
                    <p class="mt-2 text-sm text-slate-400">{{ __('ui.no_projects_help') }}</p>
                </div>
            @endforelse
        </div>
        <div class="mt-8">{{ $projects->links() }}</div>
    </section>
@endsection
