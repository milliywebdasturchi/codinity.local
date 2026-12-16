@extends('layouts.app')

@section('title', __('ui.review_challenge'))

@section('content')
    <section class="container-page py-8"><div class="mx-auto max-w-5xl">
        <a href="{{ route('challenge-management.index') }}" class="text-sm font-medium text-slate-600 hover:text-slate-900">← {{ __('ui.back_to_management') }}</a>
        <div class="mt-6 card sm:p-8">
            <div class="flex flex-wrap items-center gap-2">
                <span class="chip">{{ __('ui.challenge_status_'.$challenge->status) }}</span>
                <span class="text-xs text-slate-500">{{ $challenge->category->localizedName() }}</span>
            </div>
            <h1 class="mt-5 text-3xl font-semibold tracking-tight text-slate-950">{{ $challenge->title }}</h1>
            <p class="mt-3 text-sm text-slate-500">{{ __('ui.challenge_author') }}: {{ $challenge->author->username ?: $challenge->author->name }}</p>
            <p class="mt-4 text-lg leading-8 text-slate-700">{{ $challenge->summary }}</p>

            <div class="mt-8 grid gap-8 border-t border-slate-200 pt-8 lg:grid-cols-[1fr_18rem]">
                <div class="space-y-7">
                    <section>
                        <h2 class="section-title">{{ __('ui.challenge_instructions') }}</h2>
                        <div class="mt-3 prose-text text-sm">{{ $challenge->instructions }}</div>
                    </section>
                    @if ($challenge->evaluation_criteria)
                        <section>
                            <h2 class="section-title">{{ __('ui.evaluation_criteria') }}</h2>
                            <div class="mt-3 prose-text text-sm">{{ $challenge->evaluation_criteria }}</div>
                        </section>
                    @endif
                    @if ($challenge->resources)
                        <section>
                            <h2 class="section-title">{{ __('ui.challenge_resources') }}</h2>
                            <ul class="mt-3 space-y-2">
                                @foreach ($challenge->resources as $resource)
                                    <li><a href="{{ $resource }}" target="_blank" rel="noopener noreferrer" class="break-all text-sm text-slate-900 underline underline-offset-4 hover:text-slate-600">{{ $resource }}</a></li>
                                @endforeach
                            </ul>
                        </section>
                    @endif
                </div>
                <aside class="h-fit rounded-2xl border border-slate-200 bg-slate-50 p-5">
                    <h2 class="font-semibold text-slate-900">{{ __('ui.challenge_details') }}</h2>
                    <dl class="mt-4 space-y-3 text-sm">
                        <div class="flex justify-between gap-3"><dt class="text-slate-500">{{ __('ui.difficulty') }}</dt><dd class="text-right text-slate-700">{{ __('ui.level_'.$challenge->difficulty) }}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-slate-500">{{ __('ui.challenge_time_limit_ms') }}</dt><dd class="text-right font-mono text-slate-700">{{ $challenge->time_limit_ms }}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-slate-500">{{ __('ui.challenge_memory_limit_kb') }}</dt><dd class="text-right font-mono text-slate-700">{{ $challenge->memory_limit_kb }}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-slate-500">{{ __('ui.challenge_languages_title') }}</dt><dd class="text-right text-slate-700">{{ $challenge->languages->pluck('language')->map(fn ($key) => config('codinity.languages.'.$key.'.label', $key))->implode(', ') ?: '—' }}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-slate-500">{{ __('ui.challenge_tests_title') }}</dt><dd class="text-right font-mono text-slate-700">{{ $challenge->tests->count() }} ({{ $challenge->tests->where('is_sample', true)->count() }})</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-slate-500">{{ __('ui.access_type') }}</dt><dd class="text-right text-slate-700">{{ $challenge->is_premium ? __('ui.premium') : __('ui.free') }}</dd></div>

                    </dl>
                    <div class="mt-4 flex flex-wrap gap-2">
                        @foreach ($challenge->technologies as $technology)
                            <span class="rounded-md bg-white px-2.5 py-1 text-xs text-slate-500">{{ $technology->name }}</span>
                        @endforeach
                    </div>
                    @if ($challenge->status === 'pending_review')
                        <div class="mt-6 space-y-3 border-t border-slate-200 pt-5">
                            <form method="POST" action="{{ route('challenge-management.publish', $challenge) }}">
                                @csrf
                                <button type="submit" class="btn-primary w-full">{{ __('ui.approve_and_publish') }}</button>
                            </form>
                            <form method="POST" action="{{ route('challenge-management.request-changes', $challenge) }}" class="space-y-3">
                                @csrf
                                <label class="block text-sm font-medium text-slate-700">{{ __('ui.reviewer_notes') }}
                                    <textarea name="review_notes" rows="4" maxlength="2000" required class="form-input mt-2 text-sm">{{ old('review_notes', $challenge->review_notes) }}</textarea>
                                </label>
                                @include('auth.partials.form-errors')
                                <button type="submit" class="btn-secondary w-full">{{ __('ui.request_changes') }}</button>
                            </form>
                        </div>
                    @endif
                    @can('archive', $challenge)
                        @if ($challenge->status !== 'archived')
                            <form method="POST" action="{{ route('challenge-management.archive', $challenge) }}" class="mt-3">
                                @csrf
                                <button type="submit" class="btn-secondary">{{ __('ui.archive_challenge') }}</button>
                            </form>
                        @endif
                    @endcan
                </aside>
            </div>
        </div>
    </div>
    </section>
@endsection
