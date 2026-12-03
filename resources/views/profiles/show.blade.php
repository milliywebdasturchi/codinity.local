@extends('layouts.app')

@section('title', $user->first_name ?: $user->name)

@section('content')
    <section class="mx-auto max-w-5xl px-5 py-12 lg:px-8">
        <div class="overflow-hidden rounded-3xl border border-white/10 bg-slate-900/70">
            <div class="h-32 bg-gradient-to-r from-codinity-blue/30 via-slate-900 to-codinity-purple/30 sm:h-44"></div>
            <div class="px-6 pb-8 sm:px-10">
                <div class="-mt-12 flex flex-col gap-5 sm:-mt-14 sm:flex-row sm:items-end sm:justify-between">
                    <div class="flex items-end gap-4">
                        <div class="flex h-24 w-24 items-center justify-center rounded-2xl border-4 border-slate-900 bg-gradient-to-br from-codinity-blue to-codinity-purple text-3xl font-black text-white sm:h-28 sm:w-28">
                            {{ mb_strtoupper(mb_substr($user->first_name ?: $user->name, 0, 1)) }}
                        </div>
                        <div class="pb-1">
                            <h1 class="text-2xl font-extrabold text-white sm:text-3xl">{{ $user->first_name ?: $user->name }} {{ $user->last_name }}</h1>
                            <p class="mt-1 text-sm text-slate-400">@<span>{{ $user->username }}</span></p>
                        </div>
                    </div>
                    @if ($isOwner)
                        <a href="{{ route('profile.edit') }}" class="inline-flex justify-center rounded-xl border border-white/10 px-4 py-2.5 text-sm font-semibold text-slate-200 transition hover:bg-white/5">{{ __('ui.edit_profile') }}</a>
                    @endif
                </div>

                <div class="mt-7 flex flex-wrap gap-2">
                    <span class="rounded-full border border-blue-400/20 bg-blue-400/10 px-3 py-1 text-xs font-semibold text-blue-200">{{ __('ui.level_'.($user->profile?->level ?? 'beginner')) }}</span>
                    @if ($user->profile?->location)
                        <span class="rounded-full border border-white/10 px-3 py-1 text-xs text-slate-300">{{ $user->profile->location }}</span>
                    @endif
                    <span class="rounded-full border border-white/10 px-3 py-1 text-xs text-slate-400">{{ __('ui.member_since') }} {{ $user->created_at->format('m/Y') }}</span>
                </div>

                <div class="mt-8 grid gap-8 md:grid-cols-[1.3fr_.7fr]">
                    <div>
                        <h2 class="text-lg font-bold text-white">{{ __('ui.about_developer') }}</h2>
                        <p class="mt-3 whitespace-pre-line text-sm leading-7 text-slate-300">{{ $user->profile?->bio ?: __('ui.bio_empty') }}</p>

                        <div class="mt-8">
                            <h2 class="text-lg font-bold text-white">{{ __('ui.technologies') }}</h2>
                            @if ($user->technologies->isNotEmpty())
                                <div class="mt-3 flex flex-wrap gap-2">
                                    @foreach ($user->technologies as $technology)
                                        <span class="rounded-lg border border-white/10 bg-slate-950/60 px-3 py-1.5 text-sm text-slate-300">{{ $technology->name }}</span>
                                    @endforeach
                                </div>
                            @else
                                <p class="mt-3 text-sm text-slate-500">{{ __('ui.technologies_empty') }}</p>
                            @endif
                        </div>
                    </div>

                    <aside class="rounded-2xl border border-white/5 bg-slate-950/50 p-5">
                        <h2 class="text-sm font-bold uppercase tracking-wider text-slate-300">{{ __('ui.links') }}</h2>
                        <div class="mt-4 space-y-3">
                            @foreach ([
                                'github_url' => __('ui.github'),
                                'gitlab_url' => __('ui.gitlab'),
                                'linkedin_url' => __('ui.linkedin'),
                                'portfolio_url' => __('ui.portfolio'),
                            ] as $field => $label)
                                @if ($user->profile?->{$field})
                                    <a href="{{ $user->profile->{$field} }}" target="_blank" rel="noopener noreferrer" class="flex items-center justify-between gap-3 text-sm text-blue-300 transition hover:text-blue-200">
                                        <span>{{ $label }}</span><span aria-hidden="true">↗</span>
                                    </a>
                                @endif
                            @endforeach
                            @if (! $user->profile?->github_url && ! $user->profile?->gitlab_url && ! $user->profile?->linkedin_url && ! $user->profile?->portfolio_url)
                                <p class="text-sm text-slate-500">{{ __('ui.links_empty') }}</p>
                            @endif
                        </div>
                    </aside>
                </div>
            </div>
        </div>
    </section>
@endsection
