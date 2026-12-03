@extends('layouts.app')

@section('title', __('ui.challenges_title'))

@section('content')
    <section class="mx-auto max-w-7xl px-5 py-12 lg:px-8">
        <div class="max-w-3xl">
            <span class="text-sm font-bold uppercase tracking-[.18em] text-codinity-blue">{{ __('ui.challenges_eyebrow') }}</span>
            <h1 class="mt-3 text-3xl font-extrabold text-white sm:text-4xl">{{ __('ui.challenges_title') }}</h1>
            <p class="mt-3 text-slate-400">{{ __('ui.challenges_intro') }}</p>
        </div>

        <form method="GET" action="{{ route('challenges.index') }}" class="mt-8 rounded-2xl border border-white/10 bg-slate-900/70 p-4 sm:p-5">
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <label class="text-xs font-semibold text-slate-400 lg:col-span-2">{{ __('ui.search') }}
                    <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="{{ __('ui.search_challenges') }}" class="form-input mt-2 py-2.5 text-sm">
                </label>
                <label class="text-xs font-semibold text-slate-400">{{ __('ui.category') }}
                    <select name="category" class="form-input mt-2 py-2.5 text-sm">
                        <option value="">{{ __('ui.all_categories') }}</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->slug }}" @selected(($filters['category'] ?? '') === $category->slug)>{{ $category->localizedName() }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="text-xs font-semibold text-slate-400">{{ __('ui.technology') }}
                    <select name="technology" class="form-input mt-2 py-2.5 text-sm">
                        <option value="">{{ __('ui.all_technologies') }}</option>
                        @foreach ($technologies as $technology)
                            <option value="{{ $technology->slug }}" @selected(($filters['technology'] ?? '') === $technology->slug)>{{ $technology->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="text-xs font-semibold text-slate-400">{{ __('ui.difficulty') }}
                    <select name="difficulty" class="form-input mt-2 py-2.5 text-sm">
                        <option value="">{{ __('ui.any_difficulty') }}</option>
                        @foreach ($difficulties as $difficulty)
                            <option value="{{ $difficulty }}" @selected(($filters['difficulty'] ?? '') === $difficulty)>{{ __('ui.level_'.$difficulty) }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="text-xs font-semibold text-slate-400">{{ __('ui.challenge_format') }}
                    <select name="format" class="form-input mt-2 py-2.5 text-sm">
                        <option value="">{{ __('ui.any_format') }}</option>
                        @foreach ($formats as $format)
                            <option value="{{ $format }}" @selected(($filters['format'] ?? '') === $format)>{{ __('ui.format_'.$format) }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="text-xs font-semibold text-slate-400">{{ __('ui.access_type') }}
                    <select name="access" class="form-input mt-2 py-2.5 text-sm">
                        <option value="">{{ __('ui.all_access') }}</option>
                        <option value="free" @selected(($filters['access'] ?? '') === 'free')>{{ __('ui.free') }}</option>
                        <option value="premium" @selected(($filters['access'] ?? '') === 'premium')>{{ __('ui.premium') }}</option>
                    </select>
                </label>
                <label class="text-xs font-semibold text-slate-400">{{ __('ui.sort_by') }}
                    <select name="sort" class="form-input mt-2 py-2.5 text-sm">
                        <option value="newest" @selected(($filters['sort'] ?? 'newest') === 'newest')>{{ __('ui.newest') }}</option>
                        <option value="popular" @selected(($filters['sort'] ?? '') === 'popular')>{{ __('ui.popular') }}</option>
                    </select>
                </label>
            </div>
            <div class="mt-4 flex flex-wrap gap-3">
                <button type="submit" class="rounded-xl bg-codinity-blue px-5 py-2.5 text-sm font-bold text-white transition hover:brightness-110">{{ __('ui.apply_filters') }}</button>
                <a href="{{ route('challenges.index') }}" class="rounded-xl border border-white/10 px-5 py-2.5 text-sm font-semibold text-slate-300 transition hover:bg-white/5">{{ __('ui.clear_filters') }}</a>
            </div>
        </form>

        <div class="mt-8 flex items-center justify-between gap-4">
            <p class="text-sm text-slate-400">{{ __('ui.challenge_results', ['count' => $challenges->total()]) }}</p>
        </div>

        @if ($challenges->isNotEmpty())
            <div class="mt-4 grid gap-5 md:grid-cols-2 xl:grid-cols-3">
                @foreach ($challenges as $challenge)
                    <article class="flex flex-col rounded-2xl border border-white/10 bg-slate-900/70 p-6 transition hover:border-blue-400/25">
                        <div class="flex items-start justify-between gap-3">
                            <span class="rounded-full border border-white/10 px-3 py-1 text-xs font-medium text-slate-300">{{ $challenge->category->localizedName() }}</span>
                            @if ($challenge->is_premium)
                                <span class="rounded-full border border-violet-400/25 bg-violet-400/10 px-3 py-1 text-xs font-bold text-violet-200">{{ __('ui.premium') }}</span>
                            @else
                                <span class="rounded-full border border-emerald-400/20 bg-emerald-400/10 px-3 py-1 text-xs font-semibold text-emerald-200">{{ __('ui.free') }}</span>
                            @endif
                        </div>
                        <h2 class="mt-5 text-xl font-bold text-white">
                            <a href="{{ route('challenges.show', $challenge) }}" class="transition hover:text-codinity-blue">{{ $challenge->title }}</a>
                        </h2>
                        <p class="mt-3 flex-1 text-sm leading-6 text-slate-400">{{ $challenge->summary }}</p>
                        <div class="mt-5 flex flex-wrap gap-2">
                            @foreach ($challenge->technologies as $technology)
                                <span class="rounded-md bg-slate-950/70 px-2.5 py-1 text-xs text-slate-400">{{ $technology->name }}</span>
                            @endforeach
                        </div>
                        <div class="mt-5 flex flex-wrap items-center gap-x-4 gap-y-2 border-t border-white/5 pt-4 text-xs text-slate-500">
                            <span>{{ __('ui.level_'.$challenge->difficulty) }}</span>
                            <span>{{ __('ui.format_'.$challenge->format) }}</span>
                            @if ($challenge->estimated_hours)
                                <span>{{ __('ui.hours_count', ['count' => $challenge->estimated_hours]) }}</span>
                            @endif
                            <span>{{ __('ui.participant_count', ['count' => $challenge->participants_count]) }}</span>
                        </div>
                        <a href="{{ route('challenges.show', $challenge) }}" class="mt-5 inline-flex items-center gap-2 text-sm font-bold text-codinity-blue hover:text-blue-200">{{ __('ui.view_challenge') }} <span aria-hidden="true">→</span></a>
                    </article>
                @endforeach
            </div>
            <div class="mt-8">{{ $challenges->links() }}</div>
        @else
            <div class="mt-5 rounded-2xl border border-dashed border-white/10 bg-slate-900/40 px-6 py-16 text-center">
                <h2 class="text-lg font-bold text-white">{{ __('ui.no_challenges') }}</h2>
                <p class="mt-2 text-sm text-slate-400">{{ __('ui.no_challenges_help') }}</p>
            </div>
        @endif
    </section>
@endsection
