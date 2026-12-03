@extends('layouts.app')

@section('title', __('ui.challenge_management'))

@section('content')
    <section class="mx-auto max-w-7xl px-5 py-12 lg:px-8">
        <div class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <span class="text-sm font-bold uppercase tracking-[.18em] text-blue-300">{{ __('ui.challenge_management') }}</span>
                <h1 class="mt-3 text-3xl font-extrabold text-white">{{ $canReview ? __('ui.challenge_review_queue') : __('ui.my_challenges') }}</h1>
                <p class="mt-3 max-w-2xl text-slate-400">{{ $canReview ? __('ui.challenge_review_intro') : __('ui.my_challenges_intro') }}</p>
            </div>
            @can('create', \App\Models\Challenge::class)
                <a href="{{ route('challenge-management.create') }}" class="rounded-xl bg-codinity-blue px-5 py-3 text-center text-sm font-bold text-white transition hover:brightness-110">{{ __('ui.create_challenge') }}</a>
            @endcan
        </div>

        <form method="GET" action="{{ route('challenge-management.index') }}" class="mt-8 grid gap-4 rounded-2xl border border-white/10 bg-slate-900/70 p-5 md:grid-cols-[1fr_15rem_auto]">
            <label class="block text-sm font-medium text-slate-300">{{ __('ui.search') }}
                <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="100" class="form-input mt-2 text-sm" placeholder="{{ __('ui.search_challenges') }}">
            </label>
            <label class="block text-sm font-medium text-slate-300">{{ __('ui.challenge_status') }}
                <select name="status" class="form-input mt-2 text-sm">
                    <option value="">{{ __('ui.all_statuses') }}</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ __('ui.challenge_status_'.$status) }}</option>
                    @endforeach
                </select>
            </label>
            <div class="flex items-end gap-3">
                <button type="submit" class="rounded-xl bg-codinity-blue px-5 py-3 text-sm font-bold text-white transition hover:brightness-110">{{ __('ui.apply_filters') }}</button>
                <a href="{{ route('challenge-management.index') }}" class="rounded-xl border border-white/10 px-4 py-3 text-sm font-semibold text-slate-300 transition hover:bg-white/5">{{ __('ui.clear_filters') }}</a>
            </div>
        </form>

        <div class="mt-6 space-y-4">
            @forelse ($challenges as $challenge)
                <article class="rounded-2xl border border-white/10 bg-slate-900/70 p-5 sm:p-6">
                    <div class="flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="rounded-full border border-blue-400/20 bg-blue-400/10 px-3 py-1 text-xs font-semibold text-blue-200">{{ __('ui.challenge_status_'.$challenge->status) }}</span>
                                <span class="text-xs text-slate-500">{{ $challenge->category->localizedName() }}</span>
                                @if ($canReview)
                                    <span class="text-xs text-slate-500">{{ __('ui.challenge_author') }}: {{ $challenge->author->username ?: $challenge->author->name }}</span>
                                @endif
                            </div>
                            <h2 class="mt-3 truncate text-xl font-bold text-white">{{ $challenge->title }}</h2>
                            <p class="mt-2 line-clamp-2 text-sm leading-6 text-slate-400">{{ $challenge->summary }}</p>
                            <p class="mt-3 text-xs text-slate-500">{{ __('ui.updated_at') }}: {{ $challenge->updated_at->format('d.m.Y H:i') }}</p>
                        </div>
                        <div class="flex shrink-0 flex-wrap gap-3">
                            @if ($canReview)
                                <a href="{{ route('challenge-management.review', $challenge) }}" class="rounded-lg border border-blue-400/30 px-4 py-2.5 text-sm font-semibold text-blue-200 transition hover:bg-blue-400/10">{{ __('ui.review_challenge') }}</a>
                            @else
                                <a href="{{ route('challenge-management.show', $challenge) }}" class="rounded-lg border border-white/10 px-4 py-2.5 text-sm font-semibold text-slate-200 transition hover:bg-white/5">{{ __('ui.view_details') }}</a>
                                @can('update', $challenge)
                                    <a href="{{ route('challenge-management.edit', $challenge) }}" class="rounded-lg bg-codinity-blue px-4 py-2.5 text-sm font-bold text-white transition hover:brightness-110">{{ __('ui.edit_challenge') }}</a>
                                @endcan
                            @endif
                        </div>
                    </div>
                </article>
            @empty
                <div class="rounded-2xl border border-dashed border-white/15 bg-slate-900/40 px-6 py-12 text-center">
                    <h2 class="text-lg font-bold text-white">{{ __('ui.no_managed_challenges') }}</h2>
                    <p class="mt-2 text-sm text-slate-400">{{ __('ui.no_managed_challenges_help') }}</p>
                </div>
            @endforelse
        </div>

        <div class="mt-8">{{ $challenges->links() }}</div>
    </section>
@endsection
