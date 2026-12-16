@extends('layouts.app')

@section('title', __('ui.challenge_management'))

@section('content')
    <section class="container-page py-10">
        <header class="page-head flex flex-wrap items-end justify-between gap-4"><div><h1 class="sr-only">{{ $canReview ? __('ui.challenge_review_queue') : __('ui.my_challenges') }}</h1><p>{{ $canReview ? __('ui.challenge_review_intro') : __('ui.my_challenges_intro') }}</p></div>
            @can('create', \App\Models\Challenge::class)
                <a href="{{ route('challenge-management.create') }}" class="btn-primary">+ {{ __('ui.create_challenge') }}</a>
            @endcan
        </header>

        <form method="GET" action="{{ route('challenge-management.index') }}" class="card mt-6 grid gap-4 md:grid-cols-[1fr_15rem_auto]">
            <label class="block text-sm font-medium text-slate-700">{{ __('ui.search') }}
                <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="100" class="form-input mt-2 text-sm" placeholder="{{ __('ui.search_challenges') }}">
            </label>
            <label class="block text-sm font-medium text-slate-700">{{ __('ui.challenge_status') }}
                <select name="status" class="form-input mt-2 text-sm">
                    <option value="">{{ __('ui.all_statuses') }}</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ __('ui.challenge_status_'.$status) }}</option>
                    @endforeach
                </select>
            </label>
            <div class="flex items-end gap-3">
                <button type="submit" class="btn-primary">{{ __('ui.apply_filters') }}</button>
                <a href="{{ route('challenge-management.index') }}" class="btn-secondary">{{ __('ui.clear_filters') }}</a>
            </div>
        </form>

        <div class="mt-6 space-y-4">
            @forelse ($challenges as $challenge)
                <article class="card sm:p-6">
                    <div class="flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="chip">{{ __('ui.challenge_status_'.$challenge->status) }}</span>
                                <span class="text-xs text-slate-500">{{ $challenge->category->localizedName() }}</span>
                                @if ($canReview)
                                    <span class="text-xs text-slate-500">{{ __('ui.challenge_author') }}: {{ $challenge->author->username ?: $challenge->author->name }}</span>
                                @endif
                            </div>
                            <h2 class="mt-3 truncate text-xl font-semibold tracking-tight text-slate-900">{{ $challenge->title }}</h2>
                            <p class="mt-2 line-clamp-2 text-sm leading-6 text-slate-500">{{ $challenge->summary }}</p>
                            <p class="mt-3 text-xs text-slate-500">{{ __('ui.updated_at') }}: {{ $challenge->updated_at->format('d.m.Y H:i') }}</p>
                        </div>
                        <div class="flex shrink-0 flex-wrap gap-3">
                            @if ($canReview)
                                <a href="{{ route('challenge-management.review', $challenge) }}" class="btn-secondary">{{ __('ui.review_challenge') }}</a>
                            @else
                                <a href="{{ route('challenge-management.show', $challenge) }}" class="btn-secondary">{{ __('ui.view_details') }}</a>
                                @can('update', $challenge)
                                    <a href="{{ route('challenge-management.edit', $challenge) }}" class="btn-primary">{{ __('ui.edit_challenge') }}</a>
                                @endcan
                            @endif
                        </div>
                    </div>
                </article>
            @empty
                <div class="empty-state">
                    <h2 class="section-title">{{ __('ui.no_managed_challenges') }}</h2>
                    <p class="mt-2 text-sm text-slate-500">{{ __('ui.no_managed_challenges_help') }}</p>
                </div>
            @endforelse
        </div>

        <div class="mt-8">{{ $challenges->links() }}</div>
    </section>
@endsection
