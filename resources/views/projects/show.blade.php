@extends('layouts.app')

@section('title', $project->title)

@section('content')
    <section class="container-page py-8">
        <x-page-hero tone="lilac" glyph="⌘" :title="$project->title" :text="$project->summary" :back="[route('projects.index'), __('ui.back_to_projects')]">
            <x-slot:meta>
                <span class="chip border-stone-200 bg-white font-mono">{{ __('ui.project_status_'.$project->status) }}</span>
                <span class="chip border-stone-200 bg-white font-mono">{{ __('ui.project_type_'.$project->type) }}</span>
                <span class="chip border-stone-200 bg-white font-mono">{{ __('ui.level_'.$project->difficulty) }}</span>
                <span class="text-sm text-slate-600">{{ __('ui.project_author') }}: <span class="font-semibold text-slate-800">{{ $project->author->username ?: $project->author->name }}</span></span>
            </x-slot:meta>
            @foreach ($project->technologies as $technology)
                <span class="tag">{{ $technology->name }}</span>
            @endforeach
        </x-page-hero>

            <div class="mt-6 grid gap-6 lg:grid-cols-[minmax(0,1fr)_23rem] lg:items-start">
                <div class="card space-y-7 sm:p-8">
                    <section>
                        <h2 class="section-title">{{ __('ui.project_goal') }}</h2>
                        <p class="mt-3 prose-text text-sm">{{ $project->goal }}</p>
                    </section>
                    <section>
                        <h2 class="section-title">{{ __('ui.project_description') }}</h2>
                        <div class="mt-3 prose-text text-sm">{{ $project->description }}</div>
                    </section>
                    @if ($project->expected_outcome)
                        <section>
                            <h2 class="section-title">{{ __('ui.expected_outcome') }}</h2>
                            <p class="mt-3 prose-text text-sm">{{ $project->expected_outcome }}</p>
                        </section>
                    @endif
                    @if ($project->outcome)
                        <section>
                            <h2 class="section-title">{{ __('ui.project_result') }}</h2>
                            <p class="mt-3 prose-text text-sm">{{ $project->outcome }}</p>
                            @if ($project->final_repository_url)
                                <a href="{{ $project->final_repository_url }}" target="_blank" rel="noopener noreferrer" class="mt-3 inline-block break-all text-sm font-mono text-stone-900 underline underline-offset-2 hover:text-amber-700">{{ $project->final_repository_url }}</a>
                            @endif
                        </section>
                    @endif
                    @if ($project->repository_url)
                        <a href="{{ $project->repository_url }}" target="_blank" rel="noopener noreferrer" class="inline-block break-all text-sm font-mono text-stone-900 underline underline-offset-2 hover:text-amber-700">{{ __('ui.project_repository') }}: {{ $project->repository_url }}</a>
                    @endif
                </div>

                <aside class="card h-fit space-y-6 p-5">
                    <div>
                        <h2 class="font-bold text-slate-900">{{ __('ui.project_details') }}</h2>
                        <dl class="mt-4 space-y-3 text-sm">
                            <div class="flex justify-between gap-3"><dt class="text-slate-500">{{ __('ui.project_members') }}</dt><dd class="text-right text-slate-700">{{ __('ui.project_members_count', ['current' => $project->members->count(), 'max' => $project->max_participants]) }}</dd></div>
                            @if ($project->application_deadline)
                                <div class="flex justify-between gap-3"><dt class="text-slate-500">{{ __('ui.application_deadline') }}</dt><dd class="text-right text-slate-700">{{ $project->application_deadline->format('d.m.Y H:i') }}</dd></div>
                            @endif
                        </dl>
                        @if ($project->required_roles)
                            <h3 class="mt-5 font-mono text-xs uppercase tracking-wider text-stone-500">{{ __('ui.required_roles') }}</h3>
                            <div class="mt-2 flex flex-wrap gap-2">
                                @foreach ($project->required_roles as $role)
                                    <span class="chip chip-lilac font-mono">{{ __('ui.project_role_'.$role) }}</span>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    @if ($project->members->isNotEmpty())
                        <div class="border-t border-slate-200 pt-5">
                            <h2 class="font-bold text-slate-900">{{ __('ui.project_team') }}</h2>
                            <ul class="mt-3 space-y-3">
                                @foreach ($project->members as $member)
                                    <li class="flex flex-wrap items-center justify-between gap-2 text-sm">
                                        <span class="text-slate-700">{{ $member->first_name ? trim($member->first_name.' '.$member->last_name) : $member->name }}</span>
                                        @if ($member->pivot->role)
                                            <span class="text-xs text-slate-500">{{ __('ui.project_role_'.$member->pivot->role) }}</span>
                                        @endif
                                        @if ($member->pivot->recognized_at)
                                            <span class="chip border border-emerald-200 bg-emerald-50 text-emerald-700">★ {{ __('ui.recognized_member') }}</span>
                                        @endif
                                        @if ($project->status !== 'archived')
                                            @can('recognize-member', [$project, $member])
                                                <form method="POST" action="{{ route('projects.members.recognize', [$project, $member]) }}">
                                                    @csrf
                                                    <button class="btn-small">{{ $member->pivot->recognized_at ? __('ui.unrecognize_member') : __('ui.recognize_member') }}</button>
                                                </form>
                                            @endcan
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @can('update', $project)
                        <a href="{{ route('projects.edit', $project) }}" class="btn-secondary">{{ __('ui.edit_project') }}</a>
                    @endcan

                    @if ($application)
                        <div class="rounded-lg border border-stone-200 bg-stone-50 p-4 text-sm">
                            <p class="font-semibold text-slate-900">{{ __('ui.my_project_application') }}: {{ __('ui.application_status_'.$application->status) }}</p>
                            @if ($application->requested_role)
                                <p class="mt-2 text-xs text-slate-500">{{ __('ui.application_role') }}: {{ __('ui.project_role_'.$application->requested_role) }}</p>
                            @endif
                        </div>
                    @elseif ($isMember)
                        <p class="rounded-lg border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-700">{{ __('ui.project_member_notice') }}</p>
                    @elseif (Auth::guest())
                        <div>
                            <p class="text-sm leading-6 text-slate-500">{{ __('ui.login_to_apply_project') }}</p>
                            <a href="{{ route('login') }}" class="btn-primary mt-4">{{ __('ui.login') }}</a>
                        </div>
                    @elseif (! Auth::user()->hasVerifiedEmail())
                        <p class="text-sm leading-6 text-slate-500">{{ __('ui.verify_to_apply_project') }}</p>
                    @elseif (Auth::user()->can('apply', $project))
                        <form method="POST" action="{{ route('projects.applications.store', $project) }}" class="space-y-4 border-t border-slate-200 pt-5">
                            @csrf
                            @if ($project->required_roles)
                                <label class="block text-sm font-medium text-slate-700">{{ __('ui.application_role') }}
                                    <select name="requested_role" class="form-input mt-2 text-sm">
                                        <option value="">{{ __('ui.choose_project_role') }}</option>
                                        @foreach ($project->required_roles as $role)
                                            <option value="{{ $role }}" @selected(old('requested_role') === $role)>{{ __('ui.project_role_'.$role) }}</option>
                                        @endforeach
                                    </select>
                                </label>
                            @endif
                            <label class="block text-sm font-medium text-slate-700">{{ __('ui.application_message') }}
                                <textarea name="message" rows="4" maxlength="2000" class="form-input mt-2 text-sm">{{ old('message') }}</textarea>
                            </label>
                            @include('auth.partials.form-errors')
                            <button type="submit" class="btn-primary">{{ __('ui.apply_to_project') }}</button>
                        </form>
                    @else
                        <p class="rounded-lg border border-stone-200 bg-stone-50 p-4 text-sm text-stone-500">{{ __('ui.project_application_closed') }}</p>
                    @endif

                    @if ($applications !== null)
                        <div class="border-t border-slate-200 pt-5">
                            <h2 class="font-bold text-slate-900">{{ __('ui.project_applications') }} ({{ $applications->where('status', 'pending')->count() }})</h2>
                            <div class="mt-4 space-y-4">
                                @forelse ($applications as $projectApplication)
                                    <article class="rounded-lg border border-stone-200 bg-stone-50 p-4">
                                        <div class="flex items-start justify-between gap-3">
                                            <div>
                                                <p class="text-sm font-semibold text-slate-700">{{ $projectApplication->user->first_name ? trim($projectApplication->user->first_name.' '.$projectApplication->user->last_name) : $projectApplication->user->name }}</p>
                                                <p class="mt-1 text-xs text-slate-500">{{ __('ui.application_status_'.$projectApplication->status) }}</p>
                                            </div>
                                            @if ($projectApplication->requested_role)
                                                <span class="text-right text-xs text-slate-500">{{ __('ui.project_role_'.$projectApplication->requested_role) }}</span>
                                            @endif
                                        </div>
                                        @if ($projectApplication->message)
                                            <p class="mt-3 whitespace-pre-line text-xs leading-5 text-slate-500">{{ $projectApplication->message }}</p>
                                        @endif
                                        @if ($projectApplication->status === 'pending')
                                            <div class="mt-4 flex gap-2">
                                                <form method="POST" action="{{ route('projects.applications.accept', [$project, $projectApplication]) }}" class="flex-1">
                                                    @csrf
                                                    <button type="submit" class="inline-flex h-8 w-full items-center justify-center rounded-md border border-emerald-200 bg-emerald-50 px-3 text-xs font-medium text-emerald-700 transition hover:bg-emerald-100">{{ __('ui.accept_application') }}</button>
                                                </form>
                                                <form method="POST" action="{{ route('projects.applications.reject', [$project, $projectApplication]) }}" class="flex-1">
                                                    @csrf
                                                    <button type="submit" class="btn-small w-full">{{ __('ui.reject_application') }}</button>
                                                </form>
                                            </div>
                                        @endif
                                    </article>
                                @empty
                                    <p class="text-sm text-slate-500">{{ __('ui.no_project_applications') }}</p>
                                @endforelse
                            </div>
                        </div>
                        @if (in_array($project->status, ['open', 'in_progress'], true))
                            <form method="POST" action="{{ route('projects.complete', $project) }}" class="border-t border-slate-200 pt-5">
                                @csrf
                                <label class="block text-sm font-medium text-slate-700">{{ __('ui.project_result') }}
                                    <textarea name="outcome" rows="3" required maxlength="10000" class="form-input mt-2 text-sm">{{ old('outcome') }}</textarea>
                                </label>
                                <label class="mt-3 block text-sm font-medium text-slate-700">{{ __('ui.final_repository_url') }}
                                    <input type="url" name="final_repository_url" value="{{ old('final_repository_url') }}" maxlength="2048" class="form-input mt-2 text-sm">
                                </label>
                                @include('auth.partials.form-errors')
                                <button type="submit" class="btn-secondary mt-4 w-full text-slate-900">{{ __('ui.finish_project') }}</button>
                            </form>
                        @endif
                        @if (in_array($project->status, ['open', 'in_progress', 'completed'], true))
                            <form method="POST" action="{{ route('projects.archive', $project) }}" class="border-t border-slate-200 pt-5">
                                @csrf
                                <button type="submit" class="btn-secondary w-full text-slate-500">{{ __('ui.archive_project') }}</button>
                            </form>
                        @endif
                    @endif
                </aside>
            </div>
    </section>
@endsection
