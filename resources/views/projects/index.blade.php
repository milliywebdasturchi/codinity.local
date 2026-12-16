@extends('layouts.app')

@section('title', __('ui.projects_title'))

@section('content')
    <section class="container-page py-10">
        <x-page-hero tone="lilac" glyph="</>" :eyebrow="__('ui.projects_eyebrow')" :title="__('ui.projects_title')" :text="__('ui.projects_intro')">
            @auth
                @if (Auth::user()->hasVerifiedEmail())
                    <a href="{{ route('projects.create') }}" class="btn-primary">+ {{ __('ui.create_project') }}</a>
                @endif
            @endauth
        </x-page-hero>

        <div class="filter-layout">
            <aside class="filter-sidebar" aria-label="{{ __('ui.search') }}">
                <form method="GET" action="{{ route('projects.index') }}" class="card space-y-4 p-5">
                    <label class="block text-sm font-medium text-stone-700">{{ __('ui.search') }}
                        <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="100" class="field mt-2" placeholder="{{ __('ui.search_projects') }}">
                    </label>
                    <label class="block text-sm font-medium text-stone-700">{{ __('ui.technology') }}
                        <select name="technology" class="field mt-2">
                            <option value="">{{ __('ui.all_technologies') }}</option>
                            @foreach ($technologies as $technology)
                                <option value="{{ $technology->slug }}" @selected(($filters['technology'] ?? '') === $technology->slug)>{{ $technology->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="block text-sm font-medium text-stone-700">{{ __('ui.difficulty') }}
                        <select name="difficulty" class="field mt-2">
                            <option value="">{{ __('ui.any_difficulty') }}</option>
                            @foreach ($difficulties as $difficulty)
                                <option value="{{ $difficulty }}" @selected(($filters['difficulty'] ?? '') === $difficulty)>{{ __('ui.level_'.$difficulty) }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="block text-sm font-medium text-stone-700">{{ __('ui.project_type') }}
                        <select name="type" class="field mt-2">
                            <option value="">{{ __('ui.all_project_types') }}</option>
                            @foreach ($types as $type)
                                <option value="{{ $type }}" @selected(($filters['type'] ?? '') === $type)>{{ __('ui.project_type_'.$type) }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="block text-sm font-medium text-stone-700">{{ __('ui.challenge_status') }}
                        <select name="status" class="field mt-2">
                            <option value="">{{ __('ui.all_project_statuses') }}</option>
                            @foreach (['open', 'in_progress', 'completed'] as $status)
                                <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ __('ui.project_status_'.$status) }}</option>
                            @endforeach
                        </select>
                    </label>
                    <div class="flex flex-col gap-2">
                        <button type="submit" class="btn-primary">{{ __('ui.apply_filters') }}</button>
                        <a href="{{ route('projects.index') }}" class="btn-secondary">{{ __('ui.clear_filters') }}</a>
                    </div>
                </form>
            </aside>

            <div class="min-w-0 flex-1">
            <p class="font-mono text-sm text-stone-500">{{ __('ui.project_results', ['count' => $projects->total()]) }}</p>
            <div class="card-grid mt-4">
                @forelse ($projects as $project)
                    <article class="item-card">
                        <div class="flex flex-wrap items-center gap-2">
                            <span @class(['chip font-mono', 'border border-emerald-200 bg-emerald-50 text-emerald-700' => $project->status === 'open', 'chip-sky' => $project->status !== 'open'])>{{ __('ui.project_status_'.$project->status) }}</span>
                            <span class="chip chip-lilac font-mono">{{ __('ui.project_type_'.$project->type) }}</span>
                            <span class="font-mono text-xs text-stone-500">{{ __('ui.level_'.$project->difficulty) }}</span>
                        </div>
                        <h2 class="mt-4"><a href="{{ route('projects.show', $project) }}" class="item-title">{{ $project->title }}</a></h2>
                        <p class="mt-2 line-clamp-3 flex-1 text-sm leading-6 text-stone-600">{{ $project->summary }}</p>
                        <div class="mt-4 flex flex-wrap gap-1.5">
                            @foreach ($project->technologies as $technology)
                                <span class="tag font-mono">{{ $technology->name }}</span>
                            @endforeach
                        </div>
                        <div class="meta mt-5 justify-between border-t border-dashed border-stone-200 pt-4">
                            <span class="font-mono">{{ __('ui.project_members_count', ['current' => $project->members_count, 'max' => $project->max_participants]) }}</span>
                            <span>{{ __('ui.project_author') }}: {{ $project->author->username ?: $project->author->name }}</span>
                        </div>
                        <a href="{{ route('projects.show', $project) }}" class="link-arrow mt-4">{{ __('ui.view_project') }} <span aria-hidden="true">→</span></a>
                    </article>
                @empty
                    <div class="empty-state col-span-full">
                        <h2 class="section-title">{{ __('ui.no_projects') }}</h2>
                        <p class="mt-2 text-sm text-stone-500">{{ __('ui.no_projects_help') }}</p>
                    </div>
                @endforelse
            </div>
            <div class="mt-8">{{ $projects->links() }}</div>
            </div>
        </div>
    </section>
@endsection
