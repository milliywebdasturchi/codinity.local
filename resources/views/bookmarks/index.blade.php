@extends('layouts.app')

@section('title', __('ui.saved_items'))

@section('content')
    <section class="mx-auto max-w-5xl px-5 py-12 lg:px-8">
        <h1 class="text-3xl font-extrabold text-white">{{ __('ui.saved_items') }}</h1>
        <div class="mt-6 space-y-3">
            @forelse ($bookmarks as $bookmark)
                @php($content = $bookmark->bookmarkable)
                @if ($content instanceof \App\Models\LearningMaterial)
                    @php($title = $content->title)
                    @php($url = route('academy.show', $content))
                    @php($kind = __('ui.nav_academy'))
                @elseif ($content instanceof \App\Models\InterviewQuestion)
                    @php($title = $content->question)
                    @php($url = route('interview.show', $content))
                    @php($kind = __('ui.nav_interview'))
                @else
                    @continue
                @endif
                <article class="rounded-2xl border border-white/10 bg-slate-900/70 p-5">
                    <span class="text-xs font-semibold uppercase tracking-wide text-blue-200">{{ $kind }}</span>
                    <h2 class="mt-2 font-bold text-white"><a href="{{ $url }}" class="hover:text-blue-200">{{ $title }}</a></h2>
                </article>
            @empty
                <div class="rounded-2xl border border-dashed border-white/15 bg-slate-900/40 px-6 py-12 text-center">
                    <p class="font-semibold text-white">{{ __('ui.no_saved_items') }}</p>
                </div>
            @endforelse
        </div>
        <div class="mt-6">{{ $bookmarks->links() }}</div>
    </section>
@endsection
