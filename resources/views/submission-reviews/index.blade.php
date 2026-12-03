@extends('layouts.app')

@section('title', __('ui.submission_review_queue'))

@section('content')
    <section class="mx-auto max-w-7xl px-5 py-12 lg:px-8">
        <span class="text-sm font-bold uppercase tracking-[.18em] text-blue-300">{{ __('ui.review_queue') }}</span>
        <h1 class="mt-3 text-3xl font-extrabold text-white">{{ __('ui.submission_review_queue') }}</h1>
        <p class="mt-3 max-w-2xl text-slate-400">{{ __('ui.submission_review_intro') }}</p>

        <div class="mt-8 space-y-4">
            @forelse ($submissions as $submission)
                @php($participant = $submission->participant)
                @php($challenge = $participant->challenge)
                <article class="rounded-2xl border border-white/10 bg-slate-900/70 p-5 sm:p-6">
                    <div class="flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500">
                                <span>{{ $challenge->category->localizedName() }}</span>
                                <span>·</span>
                                <span>{{ __('ui.submission_version', ['version' => $submission->version]) }}</span>
                                <span>·</span>
                                <time>{{ $submission->submitted_at->format('d.m.Y H:i') }}</time>
                            </div>
                            <h2 class="mt-3 truncate text-xl font-bold text-white">{{ $challenge->title }}</h2>
                            <p class="mt-2 text-sm text-slate-400">{{ __('ui.submitted_by') }}:
                                {{ $participant->user->first_name ? trim($participant->user->first_name.' '.$participant->user->last_name) : $participant->user->name }}
                            </p>
                            <a href="{{ $submission->repository_url }}" target="_blank" rel="noopener noreferrer" class="mt-2 inline-block break-all text-sm text-codinity-blue hover:underline">{{ $submission->repository_url }}</a>
                        </div>
                        <a href="{{ route('submission-reviews.show', $submission) }}" class="shrink-0 rounded-xl bg-codinity-blue px-5 py-3 text-center text-sm font-bold text-white transition hover:brightness-110">{{ __('ui.review_submission') }}</a>
                    </div>
                </article>
            @empty
                <div class="rounded-2xl border border-dashed border-white/15 bg-slate-900/40 px-6 py-12 text-center">
                    <h2 class="text-lg font-bold text-white">{{ __('ui.review_queue_empty') }}</h2>
                    <p class="mt-2 text-sm text-slate-400">{{ __('ui.review_queue_empty_help') }}</p>
                </div>
            @endforelse
        </div>

        <div class="mt-8">{{ $submissions->links() }}</div>
    </section>
@endsection
