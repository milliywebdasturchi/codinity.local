@php($card = 'card')
@php($row = 'flex flex-wrap items-center justify-between gap-3 rounded-lg border border-slate-200 bg-white px-4 py-3 text-sm')

<div id="tasks" class="{{ $card }}">
    <h2 class="section-title">{{ __('ui.profile_tasks') }}</h2>
    <ul class="mt-4 space-y-3">
        @forelse ($participations as $participation)
            <li class="{{ $row }}">
                <a href="{{ route('challenges.show', $participation->challenge) }}" class="break-words font-medium text-slate-800 hover:text-slate-900">{{ $participation->challenge->title }}</a>
                <span class="chip">{{ __('ui.participant_status_'.$participation->status) }}</span>
            </li>
        @empty
            <li class="text-sm text-slate-500">{{ __('ui.profile_tasks_empty') }}</li>
        @endforelse
    </ul>
</div>

<div id="projects" class="{{ $card }}">
    <h2 class="section-title">{{ __('ui.profile_projects') }}</h2>
    <ul class="mt-4 space-y-3">
        @forelse ($projects as $project)
            <li class="{{ $row }}">
                <a href="{{ route('projects.show', $project) }}" class="break-words font-medium text-slate-800 hover:text-slate-900">{{ $project->title }}</a>
                <span class="chip">{{ __('ui.project_status_'.$project->status) }}</span>
            </li>
        @empty
            <li class="text-sm text-slate-500">{{ __('ui.profile_projects_empty') }}</li>
        @endforelse
    </ul>
</div>

<div id="achievements" class="{{ $card }}">
    <h2 class="section-title">{{ __('ui.achievements') }}</h2>
    <div class="mt-4 grid gap-3 md:grid-cols-2">
        @forelse ($user->achievements as $achievement)
            <div class="rounded-lg border border-slate-200 p-4">
                <p class="text-sm font-semibold text-slate-900"><span class="text-amber-600" aria-hidden="true">★</span> {{ $achievement->localizedName() }}</p>
                <p class="mt-1 text-xs text-slate-500">{{ $achievement->localizedDescription() }}</p>
            </div>
        @empty
            <p class="text-sm text-slate-500">{{ __('ui.achievements_empty') }}</p>
        @endforelse
    </div>
</div>

<div id="certificates" class="{{ $card }}">
    <h2 class="section-title">{{ __('ui.certificates') }}</h2>
    <ul class="mt-4 space-y-3">
        @forelse ($user->certificates as $certificate)
            <li class="{{ $row }}">
                @if ($certificate->url)
                    <a href="{{ $certificate->url }}" target="_blank" rel="noopener noreferrer" class="break-all text-slate-900 hover:text-slate-900">{{ $certificate->title }} ↗</a>
                @else
                    <span class="break-all text-slate-700">{{ $certificate->title }}</span>
                @endif
                <time class="text-xs text-slate-500">{{ $certificate->issued_on->format('d.m.Y') }}</time>
            </li>
        @empty
            <li class="text-sm text-slate-500">{{ __('ui.certificates_empty') }}</li>
        @endforelse
    </ul>
</div>
