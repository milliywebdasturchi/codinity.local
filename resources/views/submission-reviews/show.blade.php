@extends('layouts.app')

@section('title', __('ui.review_submission'))

@section('content')
    @php($participant = $submission->participant)
    @php($challenge = $participant->challenge)
    <section class="mx-auto max-w-5xl px-5 py-12 lg:px-8">
        <a href="{{ route('submission-reviews.index') }}" class="text-sm font-semibold text-codinity-blue hover:text-blue-200">← {{ __('ui.back_to_review_queue') }}</a>
        <div class="mt-6 rounded-3xl border border-white/10 bg-slate-900/70 p-6 sm:p-9">
            <div class="flex flex-wrap items-center gap-2">
                <span class="rounded-full border border-white/10 px-3 py-1 text-xs text-slate-300">{{ $challenge->category->localizedName() }}</span>
                <span class="rounded-full border border-blue-400/20 bg-blue-400/10 px-3 py-1 text-xs font-semibold text-blue-200">{{ __('ui.submission_version', ['version' => $submission->version]) }}</span>
            </div>
            <h1 class="mt-4 text-3xl font-extrabold text-white">{{ $challenge->title }}</h1>
            <p class="mt-3 text-sm text-slate-400">{{ __('ui.submitted_by') }}:
                {{ $participant->user->first_name ? trim($participant->user->first_name.' '.$participant->user->last_name) : $participant->user->name }}
                · {{ $submission->submitted_at->format('d.m.Y H:i') }}
            </p>
            <a href="{{ $submission->repository_url }}" target="_blank" rel="noopener noreferrer" class="mt-4 inline-block break-all text-sm font-semibold text-codinity-blue hover:underline">{{ $submission->repository_url }}</a>
            @if ($submission->notes)
                <p class="mt-4 whitespace-pre-line rounded-xl border border-white/10 bg-slate-950/40 p-4 text-sm leading-6 text-slate-300">{{ $submission->notes }}</p>
            @endif

            <div class="mt-8 grid gap-8 border-t border-white/10 pt-8 lg:grid-cols-[1fr_21rem]">
                <div class="space-y-7">
                    <section>
                        <h2 class="text-lg font-bold text-white">{{ __('ui.challenge_instructions') }}</h2>
                        <div class="mt-3 whitespace-pre-line text-sm leading-7 text-slate-400">{{ $challenge->instructions }}</div>
                    </section>
                    @if ($criteria)
                        <section>
                            <h2 class="text-lg font-bold text-white">{{ __('ui.evaluation_criteria') }}</h2>
                            <ol class="mt-3 list-decimal space-y-2 pl-5 text-sm leading-6 text-slate-300">
                                @foreach ($criteria as $criterion)
                                    <li>{{ $criterion }}</li>
                                @endforeach
                            </ol>
                        </section>
                    @endif
                    <div class="flex flex-wrap gap-2">
                        @foreach ($challenge->technologies as $technology)
                            <span class="rounded-md bg-slate-950/70 px-2.5 py-1 text-xs text-slate-400">{{ $technology->name }}</span>
                        @endforeach
                    </div>
                </div>

                <form method="POST" action="{{ route('submission-reviews.store', $submission) }}" class="h-fit space-y-5 rounded-2xl border border-white/10 bg-slate-950/50 p-5">
                    @csrf
                    <h2 class="text-lg font-bold text-white">{{ __('ui.submission_review') }}</h2>
                    <label class="block text-sm font-medium text-slate-300">{{ __('ui.final_decision') }}
                        <select name="decision" required class="form-input mt-2 text-sm">
                            <option value="accepted" @selected(old('decision') === 'accepted')>{{ __('ui.participant_status_accepted') }}</option>
                            <option value="revision_requested" @selected(old('decision') === 'revision_requested')>{{ __('ui.participant_status_revision_requested') }}</option>
                            <option value="rejected" @selected(old('decision') === 'rejected')>{{ __('ui.participant_status_rejected') }}</option>
                        </select>
                    </label>
                    <label class="block text-sm font-medium text-slate-300">{{ __('ui.overall_score') }}
                        <input type="number" name="overall_score" value="{{ old('overall_score', 0) }}" required min="0" max="100" class="form-input mt-2 text-sm">
                    </label>
                    @if ($criteria)
                        <fieldset class="space-y-3">
                            <legend class="text-sm font-medium text-slate-300">{{ __('ui.criteria_scores') }}</legend>
                            <p class="text-xs text-slate-500">{{ __('ui.criteria_score_help') }}</p>
                            @foreach ($criteria as $index => $criterion)
                                <label class="block text-xs leading-5 text-slate-400">{{ $criterion }}
                                    <input type="number" name="criteria_scores[{{ $index }}]" value="{{ old('criteria_scores.'.$index, 0) }}" required min="0" max="5" class="form-input mt-1 text-sm">
                                </label>
                            @endforeach
                        </fieldset>
                    @endif
                    <label class="block text-sm font-medium text-slate-300">{{ __('ui.review_feedback') }}
                        <textarea name="feedback" rows="4" required maxlength="10000" class="form-input mt-2 text-sm">{{ old('feedback') }}</textarea>
                    </label>
                    <label class="block text-sm font-medium text-slate-300">{{ __('ui.strengths') }}
                        <textarea name="strengths" rows="3" maxlength="5000" class="form-input mt-2 text-sm">{{ old('strengths') }}</textarea>
                    </label>
                    <label class="block text-sm font-medium text-slate-300">{{ __('ui.improvements') }}
                        <textarea name="improvements" rows="3" maxlength="5000" class="form-input mt-2 text-sm">{{ old('improvements') }}</textarea>
                    </label>
                    <label class="block text-sm font-medium text-slate-300">{{ __('ui.recommendations') }}
                        <textarea name="recommendations" rows="3" maxlength="5000" class="form-input mt-2 text-sm">{{ old('recommendations') }}</textarea>
                    </label>
                    @include('auth.partials.form-errors')
                    <button type="submit" class="w-full rounded-xl bg-codinity-blue px-4 py-3 text-sm font-bold text-white transition hover:brightness-110">{{ __('ui.save_submission_review') }}</button>
                </form>
            </div>
        </div>
    </section>
@endsection
