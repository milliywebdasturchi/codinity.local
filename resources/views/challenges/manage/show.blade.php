@extends('layouts.app')

@section('title', $challenge->title)

@section('content')
    <section class="mx-auto max-w-5xl px-5 py-12 lg:px-8">
        <a href="{{ route('challenge-management.index') }}" class="text-sm font-semibold text-codinity-blue hover:text-blue-200">← {{ __('ui.back_to_management') }}</a>
        <div class="mt-6 rounded-3xl border border-white/10 bg-slate-900/70 p-6 sm:p-9">
            <div class="flex flex-wrap items-center gap-2">
                <span class="rounded-full border border-blue-400/20 bg-blue-400/10 px-3 py-1 text-xs font-semibold text-blue-200">{{ __('ui.challenge_status_'.$challenge->status) }}</span>
                <span class="text-xs text-slate-500">{{ $challenge->category->localizedName() }}</span>
            </div>
            <h1 class="mt-5 text-3xl font-extrabold text-white">{{ $challenge->title }}</h1>
            <p class="mt-3 text-sm text-slate-500">{{ __('ui.challenge_author') }}: {{ $challenge->author->username ?: $challenge->author->name }}</p>
            <p class="mt-4 text-lg leading-8 text-slate-300">{{ $challenge->summary }}</p>

            @if ($challenge->review_notes)
                <aside class="mt-6 rounded-xl border border-amber-400/20 bg-amber-400/10 p-4">
                    <h2 class="text-sm font-bold text-amber-200">{{ __('ui.reviewer_notes') }}</h2>
                    <p class="mt-2 whitespace-pre-line text-sm leading-6 text-amber-100/80">{{ $challenge->review_notes }}</p>
                    @if ($challenge->reviewer)
                        <p class="mt-2 text-xs text-amber-200/60">{{ $challenge->reviewer->username ?: $challenge->reviewer->name }} · {{ $challenge->reviewed_at?->format('d.m.Y H:i') }}</p>
                    @endif
                </aside>
            @endif

            <div class="mt-8 grid gap-8 border-t border-white/10 pt-8 lg:grid-cols-[1fr_18rem]">
                <div class="space-y-7">
                    <section>
                        <h2 class="text-lg font-bold text-white">{{ __('ui.challenge_instructions') }}</h2>
                        <div class="mt-3 whitespace-pre-line text-sm leading-7 text-slate-300">{{ $challenge->instructions }}</div>
                    </section>
                    @if ($challenge->evaluation_criteria)
                        <section>
                            <h2 class="text-lg font-bold text-white">{{ __('ui.evaluation_criteria') }}</h2>
                            <div class="mt-3 whitespace-pre-line text-sm leading-7 text-slate-300">{{ $challenge->evaluation_criteria }}</div>
                        </section>
                    @endif
                    @if ($challenge->resources)
                        <section>
                            <h2 class="text-lg font-bold text-white">{{ __('ui.challenge_resources') }}</h2>
                            <ul class="mt-3 space-y-2">
                                @foreach ($challenge->resources as $resource)
                                    <li><a href="{{ $resource }}" target="_blank" rel="noopener noreferrer" class="break-all text-sm text-codinity-blue hover:underline">{{ $resource }}</a></li>
                                @endforeach
                            </ul>
                        </section>
                    @endif
                </div>
                <aside class="h-fit rounded-2xl border border-white/10 bg-slate-950/50 p-5">
                    <h2 class="font-bold text-white">{{ __('ui.challenge_details') }}</h2>
                    <dl class="mt-4 space-y-3 text-sm">
                        <div class="flex justify-between gap-3"><dt class="text-slate-500">{{ __('ui.difficulty') }}</dt><dd class="text-right text-slate-200">{{ __('ui.level_'.$challenge->difficulty) }}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-slate-500">{{ __('ui.challenge_format') }}</dt><dd class="text-right text-slate-200">{{ __('ui.format_'.$challenge->format) }}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-slate-500">{{ __('ui.access_type') }}</dt><dd class="text-right text-slate-200">{{ $challenge->is_premium ? __('ui.premium') : __('ui.free') }}</dd></div>
                        @if ($challenge->estimated_hours)
                            <div class="flex justify-between gap-3"><dt class="text-slate-500">{{ __('ui.estimated_hours') }}</dt><dd class="text-right text-slate-200">{{ __('ui.hours_count', ['count' => $challenge->estimated_hours]) }}</dd></div>
                        @endif
                    </dl>
                    <div class="mt-4 flex flex-wrap gap-2">
                        @foreach ($challenge->technologies as $technology)
                            <span class="rounded-md bg-slate-900 px-2.5 py-1 text-xs text-slate-400">{{ $technology->name }}</span>
                        @endforeach
                    </div>

                    @can('update', $challenge)
                        <a href="{{ route('challenge-management.edit', $challenge) }}" class="mt-6 block rounded-xl border border-white/10 px-4 py-3 text-center text-sm font-semibold text-slate-200 transition hover:bg-white/5">{{ __('ui.edit_challenge') }}</a>
                    @endcan
                    @can('submitForReview', $challenge)
                        <form method="POST" action="{{ route('challenge-management.submit-review', $challenge) }}" class="mt-3">
                            @csrf
                            <button type="submit" class="w-full rounded-xl bg-codinity-blue px-4 py-3 text-sm font-bold text-white transition hover:brightness-110">{{ __('ui.send_for_review') }}</button>
                        </form>
                    @endcan
                    @can('review', $challenge)
                        @if ($challenge->status === 'pending_review')
                            <a href="{{ route('challenge-management.review', $challenge) }}" class="mt-3 block rounded-xl border border-blue-400/30 px-4 py-3 text-center text-sm font-semibold text-blue-200 transition hover:bg-blue-400/10">{{ __('ui.review_challenge') }}</a>
                        @endif
                    @endcan
                </aside>
            </div>
        </div>
    </section>
@endsection
