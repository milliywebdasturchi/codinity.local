@extends('layouts.app')

@section('title', __('ui.saved_items'))

@section('content')
    <section class="container-page py-8">
        <x-page-hero tone="lilac" glyph="☆" :title="__('ui.saved_items')" />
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
                <article class="item-card flex-row items-center gap-4 p-4 sm:p-5">
                    <span @class(['flex h-11 w-11 shrink-0 items-center justify-center rounded-md border font-mono text-sm font-semibold', 'border-stone-200 bg-stone-50 text-stone-950' => $content instanceof \App\Models\LearningMaterial, 'border-amber-200 bg-amber-50 text-amber-700' => ! ($content instanceof \App\Models\LearningMaterial)])>{{ $content instanceof \App\Models\LearningMaterial ? 'Aa' : '?!' }}</span>
                    <div class="min-w-0">
                        <span class="font-mono text-xs uppercase tracking-wider text-stone-500">{{ $kind }}</span>
                        <h2 class="mt-0.5 break-words"><a href="{{ $url }}" class="item-title text-base">{{ $title }}</a></h2>
                    </div>
                </article>
            @empty
                <div class="empty-state">
                    <p class="font-semibold text-slate-900">{{ __('ui.no_saved_items') }}</p>
                </div>
            @endforelse
        </div>
        <div class="mt-6">{{ $bookmarks->links() }}</div>
    </section>
@endsection
