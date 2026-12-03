@extends('layouts.app')

@section('title', __('ui.interview_question'))

@section('content')
    <section class="mx-auto max-w-4xl px-5 py-12 lg:px-8">
        <a href="{{ route('interview.index') }}" class="text-sm font-semibold text-codinity-blue">← {{ __('ui.back_to_interview') }}</a>
        <article class="mt-6 rounded-3xl border border-white/10 bg-slate-900/70 p-6 sm:p-9">
            <div class="flex flex-wrap items-center gap-2">
                <span class="rounded-full border border-white/10 px-3 py-1 text-xs text-slate-300">{{ $question->category->localizedName() }}</span>
                <span class="rounded-full bg-blue-400/10 px-3 py-1 text-xs text-blue-200">{{ __('ui.level_'.$question->difficulty) }}</span>
            </div>
            <h1 class="mt-5 text-2xl font-extrabold leading-9 text-white sm:text-3xl">{{ $question->question }}</h1>
            <div class="mt-5 flex flex-wrap items-center justify-between gap-4 border-b border-white/10 pb-6 text-sm text-slate-500">
                <span>{{ __('ui.content_author') }}: {{ $question->author->username ?: $question->author->name }}</span>
                @auth
                    <form action="{{ route($isBookmarked ? 'interview.unbookmark' : 'interview.bookmark', $question) }}" method="POST">
                        @csrf
                        @if ($isBookmarked)
                            @method('DELETE')
                        @endif
                        <button class="rounded-lg border border-white/10 px-4 py-2 text-sm font-semibold text-slate-200 hover:border-blue-400/40" type="submit">
                            {{ $isBookmarked ? __('ui.remove_bookmark') : __('ui.save_bookmark') }}
                        </button>
                    </form>
                @endauth
            </div>
            <section class="mt-8">
                <h2 class="text-lg font-bold text-white">{{ __('ui.interview_answer') }}</h2>
                <div class="mt-3 whitespace-pre-line text-sm leading-7 text-slate-300">{{ $question->answer }}</div>
            </section>
            @if ($question->explanation)
                <section class="mt-8 border-t border-white/10 pt-6">
                    <h2 class="text-lg font-bold text-white">{{ __('ui.interview_explanation') }}</h2>
                    <div class="mt-3 whitespace-pre-line text-sm leading-7 text-slate-300">{{ $question->explanation }}</div>
                </section>
            @endif
            @if ($question->tags)
                <div class="mt-8 flex flex-wrap gap-2">
                    @foreach ($question->tags as $tag)
                        <span class="rounded-md bg-slate-950/70 px-2.5 py-1 text-xs text-slate-400">#{{ $tag }}</span>
                    @endforeach
                </div>
            @endif
        </article>
    </section>
@endsection
