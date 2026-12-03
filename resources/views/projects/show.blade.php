@extends('layouts.app')

@section('title', $project->title)

@section('content')
    <section class="mx-auto max-w-6xl px-5 py-12 lg:px-8">
        <a href="{{ route('projects.index') }}" class="text-sm font-semibold text-codinity-blue hover:text-blue-200">← {{ __('ui.back_to_projects') }}</a>
        <div class="mt-6 rounded-3xl border border-white/10 bg-slate-900/70 p-6 sm:p-9">
            <div class="flex flex-wrap items-center gap-2">
                <span class="rounded-full border border-blue-400/20 bg-blue-400/10 px-3 py-1 text-xs font-semibold text-blue-200">{{ __('ui.project_status_'.$project->status) }}</span>
                <span class="rounded-full border border-white/10 px-3 py-1 text-xs text-slate-300">{{ __('ui.project_type_'.$project->type) }}</span>
                <span class="rounded-full border border-white/10 px-3 py-1 text-xs text-slate-300">{{ __('ui.level_'.$project->difficulty) }}</span>
            </div>
            <h1 class="mt-5 text-3xl font-extrabold text-white sm:text-4xl">{{ $project->title }}</h1>
            <p class="mt-3 text-sm text-slate-400">{{ __('ui.project_author') }}: {{ $project->author->username ?: $project->author->name }}</p>
            <p class="mt-4 max-w-4xl text-lg leading-8 text-slate-300">{{ $project->summary }}</p>

            <div class="mt-5 flex flex-wrap gap-2">
                @foreach ($project->technologies as $technology)
                    <span class="rounded-md bg-slate-950/70 px-2.5 py-1 text-xs text-slate-400">{{ $technology->name }}</span>
                @endforeach
            </div>

            <div class="mt-8 grid gap-8 border-t border-white/10 pt-8 lg:grid-cols-[1fr_21rem]">
                <div class="space-y-7">
                    <section>
                        <h2 class="text-lg font-bold text-white">{{ __('ui.project_goal') }}</h2>
                        <p class="mt-3 whitespace-pre-line text-sm leading-7 text-slate-300">{{ $project->goal }}</p>
                    </section>
                    <section>
                        <h2 class="text-lg font-bold text-white">{{ __('ui.project_description') }}</h2>
                        <div class="mt-3 whitespace-pre-line text-sm leading-7 text-slate-300">{{ $project->description }}</div>
                    </section>
                    @if ($project->expected_outcome)
                        <section>
                            <h2 class="text-lg font-bold text-white">{{ __('ui.expected_outcome') }}</h2>
                            <p class="mt-3 whitespace-pre-line text-sm leading-7 text-slate-300">{{ $project->expected_outcome }}</p>
                        </section>
                    @endif
                    @if ($project->outcome)
                        <section>
                            <h2 class="text-lg font-bold text-white">{{ __('ui.project_result') }}</h2>
                            <p class="mt-3 whitespace-pre-line text-sm leading-7 text-slate-300">{{ $project->outcome }}</p>
                            @if ($project->final_repository_url)
                                <a href="{{ $project->final_repository_url }}" target="_blank" rel="noopener noreferrer" class="mt-3 inline-block break-all text-sm text-codinity-blue hover:underline">{{ $project->final_repository_url }}</a>
                            @endif
                        </section>
                    @endif
                    @if ($project->repository_url)
                        <a href="{{ $project->repository_url }}" target="_blank" rel="noopener noreferrer" class="inline-block break-all text-sm text-codinity-blue hover:underline">{{ __('ui.project_repository') }}: {{ $project->repository_url }}</a>
                    @endif
                </div>

                <aside class="h-fit space-y-6 rounded-2xl border border-white/10 bg-slate-950/50 p-5">
                    <div>
                        <h2 class="font-bold text-white">{{ __('ui.project_details') }}</h2>
                        <dl class="mt-4 space-y-3 text-sm">
                            <div class="flex justify-between gap-3"><dt class="text-slate-500">{{ __('ui.project_members') }}</dt><dd class="text-right text-slate-200">{{ __('ui.project_members_count', ['current' => $project->members->count(), 'max' => $project->max_participants]) }}</dd></div>
                            @if ($project->application_deadline)
                                <div class="flex justify-between gap-3"><dt class="text-slate-500">{{ __('ui.application_deadline') }}</dt><dd class="text-right text-slate-200">{{ $project->application_deadline->format('d.m.Y H:i') }}</dd></div>
                            @endif
                        </dl>
                        @if ($project->required_roles)
                            <h3 class="mt-5 text-xs font-bold uppercase tracking-wider text-slate-500">{{ __('ui.required_roles') }}</h3>
                            <div class="mt-2 flex flex-wrap gap-2">
                                @foreach ($project->required_roles as $role)
                                    <span class="rounded-md bg-slate-900 px-2.5 py-1 text-xs text-slate-400">{{ __('ui.project_role_'.$role) }}</span>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    @if ($project->members->isNotEmpty())
                        <div class="border-t border-white/10 pt-5">
                            <h2 class="font-bold text-white">{{ __('ui.project_team') }}</h2>
                            <ul class="mt-3 space-y-3">
                                @foreach ($project->members as $member)
                                    <li class="flex items-center justify-between gap-3 text-sm">
                                        <span class="text-slate-300">{{ $member->first_name ? trim($member->first_name.' '.$member->last_name) : $member->name }}</span>
                                        @if ($member->pivot->role)
                                            <span class="text-xs text-slate-500">{{ __('ui.project_role_'.$member->pivot->role) }}</span>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @can('update', $project)
                        <a href="{{ route('projects.edit', $project) }}" class="block rounded-xl border border-white/10 px-4 py-3 text-center text-sm font-semibold text-slate-200 transition hover:bg-white/5">{{ __('ui.edit_project') }}</a>
                    @endcan

                    @if ($application)
                        <div class="rounded-xl border border-blue-400/20 bg-blue-400/10 p-4 text-sm">
                            <p class="font-semibold text-blue-200">{{ __('ui.my_project_application') }}: {{ __('ui.application_status_'.$application->status) }}</p>
                            @if ($application->requested_role)
                                <p class="mt-2 text-xs text-slate-400">{{ __('ui.application_role') }}: {{ __('ui.project_role_'.$application->requested_role) }}</p>
                            @endif
                        </div>
                    @elseif ($isMember)
                        <p class="rounded-xl border border-emerald-400/20 bg-emerald-400/10 p-4 text-sm text-emerald-200">{{ __('ui.project_member_notice') }}</p>
                    @elseif (Auth::guest())
                        <div>
                            <p class="text-sm leading-6 text-slate-400">{{ __('ui.login_to_apply_project') }}</p>
                            <a href="{{ route('login') }}" class="mt-3 block rounded-xl bg-codinity-blue px-4 py-3 text-center text-sm font-bold text-white">{{ __('ui.login') }}</a>
                        </div>
                    @elseif (! Auth::user()->hasVerifiedEmail())
                        <p class="text-sm leading-6 text-slate-400">{{ __('ui.verify_to_apply_project') }}</p>
                    @elseif (Auth::user()->can('apply', $project))
                        <form method="POST" action="{{ route('projects.applications.store', $project) }}" class="space-y-4 border-t border-white/10 pt-5">
                            @csrf
                            @if ($project->required_roles)
                                <label class="block text-sm font-medium text-slate-300">{{ __('ui.application_role') }}
                                    <select name="requested_role" class="form-input mt-2 text-sm">
                                        <option value="">{{ __('ui.choose_project_role') }}</option>
                                        @foreach ($project->required_roles as $role)
                                            <option value="{{ $role }}" @selected(old('requested_role') === $role)>{{ __('ui.project_role_'.$role) }}</option>
                                        @endforeach
                                    </select>
                                </label>
                            @endif
                            <label class="block text-sm font-medium text-slate-300">{{ __('ui.application_message') }}
                                <textarea name="message" rows="4" maxlength="2000" class="form-input mt-2 text-sm">{{ old('message') }}</textarea>
                            </label>
                            @include('auth.partials.form-errors')
                            <button type="submit" class="w-full rounded-xl bg-codinity-blue px-4 py-3 text-sm font-bold text-white transition hover:brightness-110">{{ __('ui.apply_to_project') }}</button>
                        </form>
                    @else
                        <p class="rounded-xl border border-white/10 p-4 text-sm text-slate-400">{{ __('ui.project_application_closed') }}</p>
                    @endif

                    @if ($applications !== null)
                        <div class="border-t border-white/10 pt-5">
                            <h2 class="font-bold text-white">{{ __('ui.project_applications') }} ({{ $applications->where('status', 'pending')->count() }})</h2>
                            <div class="mt-4 space-y-4">
                                @forelse ($applications as $projectApplication)
                                    <article class="rounded-xl border border-white/10 bg-slate-900/70 p-4">
                                        <div class="flex items-start justify-between gap-3">
                                            <div>
                                                <p class="text-sm font-semibold text-slate-200">{{ $projectApplication->user->first_name ? trim($projectApplication->user->first_name.' '.$projectApplication->user->last_name) : $projectApplication->user->name }}</p>
                                                <p class="mt-1 text-xs text-slate-500">{{ __('ui.application_status_'.$projectApplication->status) }}</p>
                                            </div>
                                            @if ($projectApplication->requested_role)
                                                <span class="text-right text-xs text-slate-400">{{ __('ui.project_role_'.$projectApplication->requested_role) }}</span>
                                            @endif
                                        </div>
                                        @if ($projectApplication->message)
                                            <p class="mt-3 whitespace-pre-line text-xs leading-5 text-slate-400">{{ $projectApplication->message }}</p>
                                        @endif
                                        @if ($projectApplication->status === 'pending')
                                            <div class="mt-4 flex gap-2">
                                                <form method="POST" action="{{ route('projects.applications.accept', [$project, $projectApplication]) }}" class="flex-1">
                                                    @csrf
                                                    <button type="submit" class="w-full rounded-lg bg-emerald-500/15 px-3 py-2 text-xs font-bold text-emerald-200 hover:bg-emerald-500/25">{{ __('ui.accept_application') }}</button>
                                                </form>
                                                <form method="POST" action="{{ route('projects.applications.reject', [$project, $projectApplication]) }}" class="flex-1">
                                                    @csrf
                                                    <button type="submit" class="w-full rounded-lg border border-white/10 px-3 py-2 text-xs font-semibold text-slate-300 hover:bg-white/5">{{ __('ui.reject_application') }}</button>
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
                            <form method="POST" action="{{ route('projects.complete', $project) }}" class="border-t border-white/10 pt-5">
                                @csrf
                                <label class="block text-sm font-medium text-slate-300">{{ __('ui.project_result') }}
                                    <textarea name="outcome" rows="3" required maxlength="10000" class="form-input mt-2 text-sm">{{ old('outcome') }}</textarea>
                                </label>
                                <label class="mt-3 block text-sm font-medium text-slate-300">{{ __('ui.final_repository_url') }}
                                    <input type="url" name="final_repository_url" value="{{ old('final_repository_url') }}" maxlength="2048" class="form-input mt-2 text-sm">
                                </label>
                                @include('auth.partials.form-errors')
                                <button type="submit" class="mt-4 w-full rounded-xl border border-blue-400/30 px-4 py-3 text-sm font-bold text-blue-200 hover:bg-blue-400/10">{{ __('ui.finish_project') }}</button>
                            </form>
                        @endif
                        @if (in_array($project->status, ['open', 'in_progress', 'completed'], true))
                            <form method="POST" action="{{ route('projects.archive', $project) }}" class="border-t border-white/10 pt-5">
                                @csrf
                                <button type="submit" class="w-full rounded-xl border border-white/10 px-4 py-3 text-sm font-semibold text-slate-400 transition hover:bg-white/5">{{ __('ui.archive_project') }}</button>
                            </form>
                        @endif
                    @endif
                </aside>
            </div>
        </div>
    </section>
@endsection
