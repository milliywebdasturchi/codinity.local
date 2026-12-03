@extends('layouts.app')

@section('title', __('ui.interview_title'))

@section('content')
    <section class="mx-auto max-w-7xl px-5 py-12 lg:px-8">
        <div class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-sm font-bold uppercase tracking-[.18em] text-blue-300">{{ __('ui.interview_eyebrow') }}</p>
                <h1 class="mt-3 text-3xl font-extrabold text-white sm:text-4xl">{{ __('ui.interview_title') }}</h1>
                <p class="mt-3 max-w-2xl text-slate-400">{{ __('ui.interview_intro') }}</p>
            </div>
            @can('viewAny', \App\Models\InterviewQuestion::class)
                <a href="{{ route('interview-management.index') }}" class="rounded-xl border border-white/10 px-5 py-3 text-center text-sm font-bold text-slate-200 hover:bg-white/5">{{ __('ui.manage_interview') }}</a>
            @endcan
        </div>

        <form method="GET" action="{{ route('interview.index') }}" class="mt-8 grid gap-4 rounded-2xl border border-white/10 bg-slate-900/70 p-5 md:grid-cols-4">
            <label class="block text-sm font-medium text-slate-300 md:col-span-2">{{ __('ui.search') }}
                <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="100" class="form-input mt-2 text-sm" placeholder="{{ __('ui.search_questions') }}">
            </label>
            <label class="block text-sm font-medium text-slate-300">{{ __('ui.category') }}
                <select name="category" class="form-input mt-2 text-sm">
                    <option value="">{{ __('ui.all_categories') }}</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->slug }}" @selected(($filters['category'] ?? '') === $category->slug)>{{ $category->localizedName() }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block text-sm font-medium text-slate-300">{{ __('ui.difficulty') }}
                <select name="difficulty" class="form-input mt-2 text-sm">
                    <option value="">{{ __('ui.any_difficulty') }}</option>
                    @foreach ($difficulties as $difficulty)
                        <option value="{{ $difficulty }}" @selected(($filters['difficulty'] ?? '') === $difficulty)>{{ __('ui.level_'.$difficulty) }}</option>
                    @endforeach
                </select>
            </label>
            <div class="flex items-end gap-3 md:col-span-4">
                <button type="submit" class="rounded-xl bg-codinity-blue px-5 py-3 text-sm font-bold text-white">{{ __('ui.apply_filters') }}</button>
                <a href="{{ route('interview.index') }}" class="rounded-xl border border-white/10 px-4 py-3 text-sm font-semibold text-slate-300">{{ __('ui.clear_filters') }}</a>
            </div>
        </form>

        <p class="mt-6 text-sm text-slate-500">{{ __('ui.interview_results', ['count' => $questions->total()]) }}</p>
        <div class="mt-4 grid gap-5 lg:grid-cols-2">
            @forelse ($questions as $question)
                <article class="flex flex-col rounded-2xl border border-white/10 bg-slate-900/70 p-6">
                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        <span class="rounded-full border border-white/10 px-3 py-1 text-slate-300">{{ $question->category->localizedName() }}</span>
                        <span class="text-slate-500">{{ __('ui.level_'.$question->difficulty) }}</span>
                    </div>
                    <h2 class="mt-4 flex-1 text-lg font-bold leading-7 text-white">{{ $question->question }}</h2>
                    <div class="mt-4 flex flex-wrap gap-2">
                        @foreach ($question->tags ?? [] as $tag)
                            <span class="rounded-md bg-slate-950/70 px-2.5 py-1 text-xs text-slate-400">#{{ $tag }}</span>
                        @endforeach
                    </div>
                    <a href="{{ route('interview.show', $question) }}" class="mt-5 text-sm font-bold text-codinity-blue">{{ __('ui.view_answer') }} →</a>
                </article>
            @empty
                <div class="rounded-2xl border border-dashed border-white/15 bg-slate-900/40 px-6 py-12 text-center lg:col-span-2">
                    <h2 class="text-lg font-bold text-white">{{ __('ui.no_interview_questions') }}</h2>
                    <p class="mt-2 text-sm text-slate-400">{{ __('ui.no_interview_questions_help') }}</p>
                </div>
            @endforelse
        </div>
        <div class="mt-8">{{ $questions->links() }}</div>
    </section>
@endsection
