@extends('layouts.app')

@section('title', __('ui.interview_title'))

@section('content')
    <section class="container-page py-10">
        <x-page-hero tone="peach" glyph="?!" :eyebrow="__('ui.interview_eyebrow')" :title="__('ui.interview_title')" :text="__('ui.interview_intro')">
            @can('viewAny', \App\Models\InterviewQuestion::class)
                <a href="{{ route('interview-management.index') }}" class="btn-secondary">{{ __('ui.manage_interview') }}</a>
            @endcan
        </x-page-hero>

        <div class="filter-layout">
            <aside class="filter-sidebar" aria-label="{{ __('ui.search') }}">
                <form method="GET" action="{{ route('interview.index') }}" class="card space-y-4 p-5">
                    <label class="block text-sm font-medium text-slate-700">{{ __('ui.search') }}
                        <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="100" class="field mt-2" placeholder="{{ __('ui.search_questions') }}">
                    </label>
                    <label class="block text-sm font-medium text-slate-700">{{ __('ui.category') }}
                        <select name="category" class="field mt-2">
                            <option value="">{{ __('ui.all_categories') }}</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->slug }}" @selected(($filters['category'] ?? '') === $category->slug)>{{ $category->localizedName() }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="block text-sm font-medium text-slate-700">{{ __('ui.difficulty') }}
                        <select name="difficulty" class="field mt-2">
                            <option value="">{{ __('ui.any_difficulty') }}</option>
                            @foreach ($difficulties as $difficulty)
                                <option value="{{ $difficulty }}" @selected(($filters['difficulty'] ?? '') === $difficulty)>{{ __('ui.level_'.$difficulty) }}</option>
                            @endforeach
                        </select>
                    </label>
                    <div class="flex flex-col gap-2">
                        <button type="submit" class="btn-primary">{{ __('ui.apply_filters') }}</button>
                        <a href="{{ route('interview.index') }}" class="btn-secondary">{{ __('ui.clear_filters') }}</a>
                    </div>
                </form>
            </aside>

            <div class="min-w-0 flex-1">
            <p class="text-sm text-slate-500">{{ __('ui.interview_results', ['count' => $questions->total()]) }}</p>
            <div class="card-grid mt-4">
                @forelse ($questions as $question)
                    <article class="item-card">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="chip chip-peach">{{ $question->category->localizedName() }}</span>
                            <span class="font-mono text-xs font-semibold text-stone-600">{{ __('ui.level_'.$question->difficulty) }}</span>
                        </div>
                        <h2 class="mt-4 flex-1"><a href="{{ route('interview.show', $question) }}" class="item-title leading-7"><span class="mr-1 font-mono text-amber-600" aria-hidden="true">Q.</span>{{ $question->question }}</a></h2>
                        <div class="meta mt-4">
                            @foreach ($question->tags ?? [] as $tag)
                                <span>#{{ $tag }}</span>
                            @endforeach
                        </div>
                        <a href="{{ route('interview.show', $question) }}" class="link-arrow mt-4">{{ __('ui.view_answer') }} <span aria-hidden="true">→</span></a>
                    </article>
                @empty
                    <div class="empty-state col-span-full">
                        <h2 class="section-title">{{ __('ui.no_interview_questions') }}</h2>
                        <p class="mt-2 text-sm text-slate-500">{{ __('ui.no_interview_questions_help') }}</p>
                    </div>
                @endforelse
            </div>
            <div class="mt-8">{{ $questions->links() }}</div>
            </div>
        </div>
    </section>
@endsection
