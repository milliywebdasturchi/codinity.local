@extends('layouts.app')

@section('title', __('ui.interview_question'))

@section('content')
    <section class="container-page py-8">
        <x-page-hero tone="peach" glyph="?!" :eyebrow="__('ui.interview_question')" :title="$question->question" :back="[route('interview.index'), __('ui.back_to_interview')]">
            <x-slot:meta>
                <span class="chip border-stone-200 bg-white">{{ $question->category->localizedName() }}</span>
                <span class="chip border-stone-200 bg-white font-mono">{{ __('ui.level_'.$question->difficulty) }}</span>
                <span class="text-sm text-slate-600">{{ __('ui.content_author') }}: <span class="font-semibold text-slate-800">{{ $question->author->username ?: $question->author->name }}</span></span>
            </x-slot:meta>
            @auth
                <form action="{{ route($isBookmarked ? 'interview.unbookmark' : 'interview.bookmark', $question) }}" method="POST">
                    @csrf
                    @if ($isBookmarked)
                        @method('DELETE')
                    @endif
                    <button class="btn-secondary" type="submit">{{ $isBookmarked ? '★ '.__('ui.remove_bookmark') : '☆ '.__('ui.save_bookmark') }}</button>
                </form>
            @endauth
        </x-page-hero>

        <div class="mx-auto mt-6 max-w-4xl space-y-5">
            <section class="card sm:p-8">
                <h2 class="flex items-center gap-2 section-title">
                    <span class="flex h-8 w-8 items-center justify-center rounded-md border border-stone-200 bg-stone-50 font-mono text-sm text-stone-950" aria-hidden="true">A</span>
                    {{ __('ui.interview_answer') }}
                </h2>
                <div class="prose-text mt-4">{{ $question->answer }}</div>
            </section>
            @if ($question->explanation)
                <section class="card bg-[#fbf8f3] sm:p-8">
                    <h2 class="flex items-center gap-2 section-title">
                        <span class="flex h-8 w-8 items-center justify-center rounded-md border border-amber-200 bg-amber-50 font-mono text-sm text-amber-700" aria-hidden="true">i</span>
                        {{ __('ui.interview_explanation') }}
                    </h2>
                    <div class="prose-text mt-4">{{ $question->explanation }}</div>
                </section>
            @endif
            @if ($question->tags)
                <div class="flex flex-wrap gap-1.5">
                    @foreach ($question->tags as $tag)
                        <span class="tag">#{{ $tag }}</span>
                    @endforeach
                </div>
            @endif
        </div>
    </section>
@endsection
