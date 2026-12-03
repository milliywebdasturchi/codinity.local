@extends('layouts.app')

@section('title', $challenge->title)

@section('content')
    <section class="mx-auto max-w-5xl px-5 py-12 lg:px-8">
        <a href="{{ route('challenges.index') }}" class="text-sm font-semibold text-codinity-blue hover:text-blue-200">← {{ __('ui.back_to_challenges') }}</a>
        <div class="mt-6 rounded-3xl border border-white/10 bg-slate-900/70 p-6 sm:p-9">
            <div class="flex flex-wrap items-center gap-2">
                <span class="rounded-full border border-white/10 px-3 py-1 text-xs text-slate-300">{{ $challenge->category->localizedName() }}</span>
                <span class="rounded-full border border-blue-400/20 bg-blue-400/10 px-3 py-1 text-xs font-semibold text-blue-200">{{ __('ui.level_'.$challenge->difficulty) }}</span>
                <span class="rounded-full border border-white/10 px-3 py-1 text-xs text-slate-300">{{ __('ui.format_'.$challenge->format) }}</span>
                <span class="rounded-full border {{ $challenge->is_premium ? 'border-violet-400/25 bg-violet-400/10 text-violet-200' : 'border-emerald-400/20 bg-emerald-400/10 text-emerald-200' }} px-3 py-1 text-xs font-semibold">{{ $challenge->is_premium ? __('ui.premium') : __('ui.free') }}</span>
            </div>
            <h1 class="mt-5 text-3xl font-extrabold text-white sm:text-4xl">{{ $challenge->title }}</h1>
            <p class="mt-4 max-w-3xl text-lg leading-8 text-slate-300">{{ $challenge->summary }}</p>
            <div class="mt-5 flex flex-wrap gap-2">
                @foreach ($challenge->technologies as $technology)
                    <span class="rounded-md bg-slate-950/70 px-2.5 py-1 text-xs text-slate-400">{{ $technology->name }}</span>
                @endforeach
                @if ($challenge->estimated_hours)
                    <span class="rounded-md bg-slate-950/70 px-2.5 py-1 text-xs text-slate-400">{{ __('ui.hours_count', ['count' => $challenge->estimated_hours]) }}</span>
                @endif
            </div>

            <div class="mt-8 grid gap-8 border-t border-white/10 pt-8 lg:grid-cols-[1fr_19rem]">
                <div class="space-y-8">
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
                </div>

                <aside class="h-fit rounded-2xl border border-white/10 bg-slate-950/50 p-5">
                    <h2 class="font-bold text-white">{{ __('ui.your_participation') }}</h2>
                    @if ($participant)
                        <div class="mt-3 rounded-lg bg-blue-400/10 px-3 py-2 text-sm text-blue-200">
                            {{ __('ui.participation_status') }}: {{ __('ui.participant_status_'.$participant->status) }}
                        </div>
                        @if (in_array($participant->status, ['in_progress', 'revision_requested'], true))
                            <form method="POST" action="{{ route('challenges.submissions.store', $challenge) }}" class="mt-5 space-y-4">
                                @csrf
                                <label class="block text-sm font-medium text-slate-300">{{ __('ui.repository_url') }}
                                    <input type="url" name="repository_url" value="{{ old('repository_url') }}" required maxlength="2048" placeholder="https://github.com/username/repository" class="form-input mt-2 text-sm">
                                </label>
                                <label class="block text-sm font-medium text-slate-300">{{ __('ui.submission_notes') }}
                                    <textarea name="notes" rows="3" maxlength="2000" class="form-input mt-2 text-sm">{{ old('notes') }}</textarea>
                                </label>
                                @include('auth.partials.form-errors')
                                <button type="submit" class="w-full rounded-xl bg-codinity-blue px-4 py-3 text-sm font-bold text-white transition hover:brightness-110">{{ __('ui.submit_solution') }}</button>
                            </form>
                        @endif
                        @if ($participant->submissions->isNotEmpty())
                            <div class="mt-6 border-t border-white/10 pt-5">
                                <h3 class="text-sm font-bold text-white">{{ __('ui.submission_history') }}</h3>
                                <ol class="mt-3 space-y-3">
                                    @foreach ($participant->submissions as $submission)
                                        <li class="rounded-lg border border-white/5 bg-slate-900/70 p-3">
                                            <div class="flex justify-between gap-3 text-xs">
                                                <span class="font-semibold text-slate-200">{{ __('ui.submission_version', ['version' => $submission->version]) }}</span>
                                                <time class="text-slate-500">{{ $submission->submitted_at->format('d.m.Y H:i') }}</time>
                                            </div>
                                            <a href="{{ $submission->repository_url }}" target="_blank" rel="noopener noreferrer" class="mt-2 block break-all text-xs text-codinity-blue hover:underline">{{ $submission->repository_url }}</a>
                                            @if ($submission->notes)
                                                <p class="mt-2 whitespace-pre-line text-xs leading-5 text-slate-400">{{ $submission->notes }}</p>
                                            @endif
                                            @if ($submission->review)
                                                <div class="mt-4 border-t border-white/10 pt-3">
                                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                                        <span class="text-xs font-semibold text-blue-200">{{ __('ui.participant_status_'.$submission->review->decision) }}</span>
                                                        <span class="text-xs text-slate-400">{{ __('ui.overall_score') }}: {{ $submission->review->overall_score }}/100</span>
                                                    </div>
                                                    <p class="mt-2 whitespace-pre-line text-xs leading-5 text-slate-300">{{ $submission->review->feedback }}</p>
                                                    @if ($submission->review->criteria_scores)
                                                        <ul class="mt-3 space-y-1">
                                                            @foreach ($submission->review->criteria_scores as $score)
                                                                <li class="flex justify-between gap-3 text-xs text-slate-400">
                                                                    <span>{{ $score['criterion'] }}</span>
                                                                    <span class="shrink-0">{{ $score['score'] }}/5</span>
                                                                </li>
                                                            @endforeach
                                                        </ul>
                                                    @endif
                                                    @foreach (['strengths', 'improvements', 'recommendations'] as $reviewField)
                                                        @if ($submission->review->$reviewField)
                                                            <p class="mt-3 text-xs leading-5 text-slate-400">
                                                                <span class="font-semibold text-slate-300">{{ __('ui.'.$reviewField) }}:</span>
                                                                {{ $submission->review->$reviewField }}
                                                            </p>
                                                        @endif
                                                    @endforeach
                                                    <p class="mt-2 text-right text-[11px] text-slate-500">{{ $submission->review->reviewer->username ?: $submission->review->reviewer->name }} · {{ $submission->review->reviewed_at->format('d.m.Y H:i') }}</p>
                                                </div>
                                            @endif
                                        </li>
                                    @endforeach
                                </ol>
                            </div>
                        @endif
                    @elseif (Auth::guest())
                        <p class="mt-3 text-sm leading-6 text-slate-400">{{ __('ui.login_to_participate') }}</p>
                        <a href="{{ route('login') }}" class="mt-4 block rounded-xl bg-codinity-blue px-4 py-3 text-center text-sm font-bold text-white transition hover:brightness-110">{{ __('ui.login') }}</a>
                    @elseif (! Auth::user()->hasVerifiedEmail())
                        <p class="mt-3 text-sm leading-6 text-slate-400">{{ __('ui.verify_to_participate') }}</p>
                        <a href="{{ route('verification.notice') }}" class="mt-4 block rounded-xl border border-white/10 px-4 py-3 text-center text-sm font-semibold text-slate-200">{{ __('ui.verify_email') }}</a>
                    @else
                        <p class="mt-3 text-sm leading-6 text-slate-400">{{ __('ui.join_challenge_help') }}</p>
                        <form method="POST" action="{{ route('challenges.join', $challenge) }}" class="mt-4">
                            @csrf
                            <button type="submit" class="w-full rounded-xl bg-codinity-blue px-4 py-3 text-sm font-bold text-white transition hover:brightness-110">{{ __('ui.start_challenge') }}</button>
                        </form>
                    @endif
                </aside>
            </div>
        </div>
    </section>
@endsection
