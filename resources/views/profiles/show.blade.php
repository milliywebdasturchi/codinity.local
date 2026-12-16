@extends('layouts.app')

@section('title', $user->first_name ?: $user->name)

@section('content')
    @php
        $xp = app(\App\Services\XpService::class)->summary($user);
        $fullName = trim(($user->first_name ?: $user->name).' '.$user->last_name);
        $icons = [
            'github_url' => [__('ui.github'), '<path d="M12 .5a11.5 11.5 0 0 0-3.64 22.41c.58.1.79-.25.79-.56v-2c-3.2.7-3.88-1.54-3.88-1.54-.52-1.33-1.28-1.69-1.28-1.69-1.05-.71.08-.7.08-.7 1.16.08 1.77 1.19 1.77 1.19 1.03 1.77 2.7 1.26 3.36.96.1-.75.4-1.26.73-1.55-2.55-.29-5.24-1.28-5.24-5.69 0-1.26.45-2.28 1.19-3.09-.12-.29-.52-1.47.11-3.06 0 0 .97-.31 3.17 1.18a11 11 0 0 1 5.77 0c2.2-1.49 3.17-1.18 3.17-1.18.63 1.59.23 2.77.11 3.06.74.81 1.19 1.83 1.19 3.09 0 4.42-2.69 5.39-5.25 5.68.41.36.78 1.06.78 2.14v3.17c0 .31.21.67.8.56A11.5 11.5 0 0 0 12 .5z"/>'],
            'gitlab_url' => [__('ui.gitlab'), '<path d="m23.6 9.6-.03-.09-3.25-8.48a.85.85 0 0 0-1.62.1l-2.2 6.72H7.5L5.3 1.13a.85.85 0 0 0-1.62-.1L.43 9.5l-.03.1a6.04 6.04 0 0 0 2 6.97l.01.01 4.96 3.71 2.45 1.86 1.5 1.12a1 1 0 0 0 1.22 0l1.5-1.12 2.45-1.86 4.98-3.73a6.04 6.04 0 0 0 2.13-6.96z"/>'],
            'linkedin_url' => [__('ui.linkedin'), '<path d="M20.45 20.45h-3.56v-5.57c0-1.33-.03-3.04-1.85-3.04-1.86 0-2.14 1.45-2.14 2.94v5.67H9.34V9h3.41v1.56h.05c.48-.9 1.64-1.85 3.37-1.85 3.6 0 4.27 2.37 4.27 5.46v6.28zM5.34 7.43a2.06 2.06 0 1 1 0-4.13 2.06 2.06 0 0 1 0 4.13zM7.12 20.45H3.56V9h3.56v11.45z"/>'],
            'portfolio_url' => [__('ui.portfolio'), '<path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm0 2c.9 0 2.2 1.7 2.7 5H9.3C9.8 5.7 11.1 4 12 4zM4.3 13a8 8 0 0 1 0-2h3.02a17 17 0 0 0 0 2zm.6 2h2.6c.3 1.3.7 2.4 1.2 3.3A8 8 0 0 1 4.9 15zm2.6-6H4.9a8 8 0 0 1 3.8-3.3c-.5.9-.9 2-1.2 3.3zM12 20c-.9 0-2.2-1.7-2.7-5h5.4c-.5 3.3-1.8 5-2.7 5zm2.9-7H9.1a15 15 0 0 1 0-2h5.8a15 15 0 0 1 0 2zm.4 5.3c.5-.9.9-2 1.2-3.3h2.6a8 8 0 0 1-3.8 3.3zM16.7 13a17 17 0 0 0 0-2h3.02a8 8 0 0 1 0 2zm.8-4c-.3-1.3-.7-2.4-1.2-3.3A8 8 0 0 1 19.1 9z"/>'],
        ];

        // Activity calendar: weeks as columns, Sunday on top (like the reference).
        $start = \Illuminate\Support\Carbon::create($year, 1, 1);
        $offset = $start->dayOfWeek;
        $daysInYear = $start->isLeapYear() ? 366 : 365;
        $weeks = (int) ceil(($offset + $daysInYear) / 7);
        $today = now()->startOfDay();
        $activeDays = $activity->count();
        $lastDate = $activity->keys()->sort()->last();
        $dots = ['bg-stone-100', 'bg-stone-300', 'bg-stone-500', 'bg-stone-950'];
        $monthNames = [
            'uz' => ['Yan', 'Fev', 'Mar', 'Apr', 'May', 'Iyn', 'Iyl', 'Avg', 'Sen', 'Okt', 'Noy', 'Dek'],
            'ru' => ['Янв', 'Фев', 'Мар', 'Апр', 'Май', 'Июн', 'Июл', 'Авг', 'Сен', 'Окт', 'Ноя', 'Дек'],
        ];
        $months = [];
        for ($m = 1; $m <= 12; $m++) {
            $first = \Illuminate\Support\Carbon::create($year, $m, 1);
            $months[(int) floor(($offset + $first->dayOfYear - 1) / 7)] = $monthNames[app()->getLocale()][$m - 1] ?? $first->format('M');
        }
        $dayLabels = [0 => 'S', 1 => 'M', 2 => 'T', 3 => 'W', 4 => 'Th', 5 => 'F', 6 => 'S'];

        $sectionTitle = 'text-sm font-semibold text-slate-900';
        $row = 'flex flex-wrap items-center justify-between gap-3 rounded-lg border border-slate-200 px-4 py-3 text-sm';
    @endphp

    <section class="container-page py-8">
        <div class="grid gap-8 lg:grid-cols-[15rem_minmax(0,1fr)]">
            {{-- Left: identity --}}
            <aside class="lg:border-r lg:border-slate-200 lg:pr-8">
                <div class="mx-auto w-full max-w-[15rem]">
                    @if ($user->profile?->avatar_path)
                        <img src="{{ route('profiles.avatar', $user->username) }}" alt="" class="aspect-square w-full rounded-2xl border border-slate-200 object-cover">
                    @else
                        <div class="flex aspect-square w-full items-center justify-center rounded-2xl bg-slate-200 text-5xl font-semibold text-slate-500">
                            {{ mb_strtoupper(mb_substr($user->first_name ?: $user->name, 0, 1)) }}
                        </div>
                    @endif

                    <div class="mt-4 text-center">
                        <h1 class="break-words text-base font-semibold text-slate-900">{{ $fullName }}</h1>
                        <p class="text-sm text-slate-400">@<span>{{ $user->username }}</span></p>
                        <p class="mt-2 flex items-center justify-center gap-2 text-sm text-slate-700">{{ __('ui.level_'.$xp['level']) }} <span class="rounded-md border border-amber-200 bg-amber-50 px-2 py-0.5 font-mono text-xs font-medium text-amber-700">{{ $xp['total'] }} XP</span></p>
                        @if ($user->profile?->location)
                            <p class="mt-1 text-xs text-slate-500">{{ $user->profile->location }}</p>
                        @endif
                    </div>

                    <div class="mt-4 flex w-full items-stretch gap-2">
                        @foreach ($icons as $field => [$label, $path])
                            @if ($user->profile?->{$field})
                                <a href="{{ $user->profile->{$field} }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $label }}" title="{{ $label }}" class="flex h-9 min-w-0 flex-1 items-center justify-center rounded-md bg-slate-900 text-white transition hover:bg-slate-700">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">{!! $path !!}</svg>
                                </a>
                            @endif
                        @endforeach
                    </div>

                    @if ($isOwner)
                        <a href="{{ route('profile.edit') }}" class="btn-secondary mt-5 w-full">{{ __('ui.edit_profile') }}</a>
                    @endif

                    <div class="mt-5 border-t border-slate-200 pt-4 text-sm">
                        <p class="text-slate-700"><span class="font-semibold text-slate-900">{{ __('ui.profile_about') }}:</span> {{ $user->profile?->bio ?: __('ui.bio_empty') }}</p>

                        <p class="mt-4 font-semibold text-slate-900">{{ __('ui.profile_skills') }}:</p>
                        @if ($user->technologies->isNotEmpty())
                            <div class="mt-2 flex flex-wrap gap-1.5">
                                @foreach ($user->technologies as $technology)
                                    <span class="chip">{{ $technology->name }}</span>
                                @endforeach
                            </div>
                        @else
                            <p class="mt-2 text-slate-500">{{ __('ui.technologies_empty') }}</p>
                        @endif
                    </div>
                </div>
            </aside>

            {{-- Right: activity and work --}}
            <div class="min-w-0 space-y-8">
                <div id="activity" class="panel p-5 sm:p-6">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="{{ $sectionTitle }} mr-1">{{ __('ui.profile_activity') }}</h2>
                            <span class="rounded-md border border-slate-200 bg-slate-50 px-2 py-0.5 font-mono text-xs text-slate-600">{{ __('ui.profile_active_days', ['count' => $activeDays]) }}</span>
                            @if ($lastDate)
                                <span class="rounded-md border border-slate-200 px-2 py-0.5 text-xs text-slate-600">{{ __('ui.profile_last_activity') }}: {{ \Illuminate\Support\Carbon::parse($lastDate)->format('d.m.Y') }}</span>
                            @endif
                        </div>
                        <form method="GET" action="{{ route('profiles.show', $user->username) }}">
                            <select name="year" class="field !h-8 !w-auto !py-0 text-sm font-semibold" aria-label="{{ __('ui.profile_activity') }}" onchange="this.form.submit()">
                                @foreach ($years as $y)
                                    <option value="{{ $y }}" @selected($y === $year)>{{ $y }}</option>
                                @endforeach
                            </select>
                        </form>
                    </div>

                    <div class="mt-5 overflow-x-auto pb-1">
                        <div class="grid min-w-[40rem] grid-flow-col grid-rows-8 gap-1" style="grid-template-columns: 1.5rem repeat({{ $weeks }}, minmax(0, 1fr))" role="img" aria-label="{{ __('ui.profile_activity') }} {{ $year }}">
                            {{-- First column: weekday names, top to bottom --}}
                            <span aria-hidden="true"></span>
                            @foreach ($dayLabels as $label)
                                <span class="flex items-center text-[11px] leading-none text-slate-400" aria-hidden="true">{{ $label }}</span>
                            @endforeach

                            @for ($w = 0; $w < $weeks; $w++)
                                <span class="whitespace-nowrap text-[11px] leading-4 text-slate-500" aria-hidden="true">{{ $months[$w] ?? '' }}</span>
                                @for ($d = 0; $d < 7; $d++)
                                    @php
                                        $dayIndex = $w * 7 + $d - $offset;
                                        $date = $dayIndex >= 0 && $dayIndex < $daysInYear ? $start->copy()->addDays($dayIndex) : null;
                                        $count = $date ? ($activity[$date->format('Y-m-d')] ?? 0) : 0;
                                    @endphp
                                    @if ($date && $date->lte($today))
                                        <span class="aspect-square w-full rounded-full {{ $dots[min($count, 3)] }}" title="{{ $date->format('d.m.Y') }}{{ $count ? ' · '.$count : '' }}"></span>
                                    @else
                                        <span class="aspect-square w-full"></span>
                                    @endif
                                @endfor
                            @endfor
                        </div>
                    </div>
                </div>

                <div id="tasks">
                    <h2 class="{{ $sectionTitle }}">{{ __('ui.profile_tasks') }}</h2>
                    <ul class="mt-4 space-y-2">
                        @forelse ($participations as $participation)
                            <li class="{{ $row }}">
                                <a href="{{ route('challenges.show', $participation->challenge) }}" class="break-words font-medium text-slate-900 hover:underline">{{ $participation->challenge->title }}</a>
                                <span class="chip">{{ __('ui.participant_status_'.$participation->status) }}</span>
                            </li>
                        @empty
                            <li class="text-sm text-slate-500">{{ __('ui.profile_tasks_empty') }}</li>
                        @endforelse
                    </ul>
                </div>

                <div id="projects">
                    <h2 class="{{ $sectionTitle }}">{{ __('ui.profile_projects') }}</h2>
                    <ul class="mt-4 space-y-2">
                        @forelse ($projects as $project)
                            <li class="{{ $row }}">
                                <a href="{{ route('projects.show', $project) }}" class="break-words font-medium text-slate-900 hover:underline">{{ $project->title }}</a>
                                <span class="chip">{{ __('ui.project_status_'.$project->status) }}</span>
                            </li>
                        @empty
                            <li class="text-sm text-slate-500">{{ __('ui.profile_projects_empty') }}</li>
                        @endforelse
                    </ul>
                </div>

                <div id="achievements">
                    <h2 class="{{ $sectionTitle }}">{{ __('ui.achievements') }}</h2>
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

                <div id="certificates">
                    <h2 class="{{ $sectionTitle }}">{{ __('ui.certificates') }}</h2>
                    <ul class="mt-4 space-y-2">
                        @forelse ($user->certificates as $certificate)
                            <li class="{{ $row }}">
                                @if ($certificate->url)
                                    <a href="{{ $certificate->url }}" target="_blank" rel="noopener noreferrer" class="break-all font-medium text-slate-900 hover:underline">{{ $certificate->title }} ↗</a>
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
            </div>
        </div>
    </section>
@endsection
