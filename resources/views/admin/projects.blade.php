@extends('layouts.app')

@section('title', __('ui.admin_projects'))

@section('content')
    <section class="page">
        @include('admin.partials.heading', ['title' => __('ui.admin_projects')])
        <div class="panel mt-4">
            <form method="GET" action="{{ route('admin.projects.index') }}" class="flex flex-wrap gap-3 p-4">
                <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="100" aria-label="{{ __('ui.search') }}" placeholder="{{ __('ui.search') }}" class="field sm:w-64">
                <select name="status" aria-label="{{ __('ui.admin_state') }}" class="field sm:w-48">
                    <option value="">{{ __('ui.admin_all') }}</option>
                    @foreach (['open', 'in_progress', 'completed', 'archived'] as $status)
                        <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ __('ui.project_status_'.$status) }}</option>
                    @endforeach
                </select>
                <button class="btn-primary">{{ __('ui.apply_filters') }}</button>
            </form>
            <div class="relative overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>{{ __('ui.admin_name') }}</th>
                            <th>{{ __('ui.admin_author') }}</th>
                            <th>{{ __('ui.admin_members') }}</th>
                            <th>{{ __('ui.admin_state') }}</th>
                            <th><span class="sr-only">{{ __('ui.admin_action') }}</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($projects as $project)
                            <tr>
                                <td class="min-w-[12rem]"><a href="{{ route('projects.show', $project) }}" class="font-semibold text-slate-800 hover:text-slate-900">{{ $project->title }}</a></td>
                                <td>{{ $project->author->username ?: $project->author->name }}</td>
                                <td>{{ $project->members_count }}/{{ $project->max_participants }}</td>
                                <td><span class="badge">{{ __('ui.project_status_'.$project->status) }}</span></td>
                                <td>
                                    <div class="flex justify-end gap-2">
                                        @can('update', $project)
                                            <a href="{{ route('projects.edit', $project) }}" class="btn-small">{{ __('ui.edit_content') }}</a>
                                        @endcan
                                        @if ($project->status !== 'archived')
                                            <form method="POST" action="{{ route('projects.archive', $project) }}" onsubmit="return confirm(@js(__('ui.admin_confirm')))">
                                                @csrf
                                                <button class="btn-small">{{ __('ui.admin_archive') }}</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5">{{ __('ui.admin_empty') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($projects->hasPages())
                <div class="border-t border-slate-200 p-4">{{ $projects->links() }}</div>
            @endif
        </div>
    </section>
@endsection
