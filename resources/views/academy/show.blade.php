@extends('layouts.app')

@section('title', $material->title)

@section('content')
    <section class="mx-auto max-w-4xl px-5 py-12 lg:px-8">
        <a href="{{ route('academy.index') }}" class="text-sm font-semibold text-codinity-blue">← {{ __('ui.back_to_academy') }}</a>
        <article class="mt-6 rounded-3xl border border-white/10 bg-slate-900/70 p-6 sm:p-9">
            <div class="flex flex-wrap items-center gap-2">
                <span class="rounded-full border border-white/10 px-3 py-1 text-xs text-slate-300">{{ $material->category->localizedName() }}</span>
                <span class="rounded-full bg-blue-400/10 px-3 py-1 text-xs text-blue-200">{{ __('ui.material_type_'.$material->type) }}</span>
                <span class="text-xs text-slate-400">{{ __('ui.content_language_'.$material->language) }}</span>
                <span class="text-xs text-slate-400">{{ __('ui.level_'.$material->level) }}</span>
            </div>
            <h1 class="mt-5 text-3xl font-extrabold text-white sm:text-4xl">{{ $material->title }}</h1>
            <p class="mt-4 text-lg leading-8 text-slate-300">{{ $material->summary }}</p>
            <div class="mt-5 flex flex-wrap items-center justify-between gap-4 border-b border-white/10 pb-6 text-sm text-slate-500">
                <span>{{ __('ui.content_author') }}: {{ $material->author->username ?: $material->author->name }}</span>
                @auth
                    <form action="{{ route($isBookmarked ? 'academy.unbookmark' : 'academy.bookmark', $material) }}" method="POST">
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
            <div class="prose prose-invert mt-8 max-w-none whitespace-pre-line text-sm leading-7 text-slate-300">{{ $material->content }}</div>
            @if ($material->external_url)
                <a href="{{ $material->external_url }}" target="_blank" rel="noopener noreferrer" class="mt-8 inline-flex rounded-xl bg-codinity-blue px-5 py-3 text-sm font-bold text-white">{{ __('ui.open_learning_resource') }}</a>
            @endif
            @if ($material->tags)
                <div class="mt-8 flex flex-wrap gap-2">
                    @foreach ($material->tags as $tag)
                        <span class="rounded-md bg-slate-950/70 px-2.5 py-1 text-xs text-slate-400">#{{ $tag }}</span>
                    @endforeach
                </div>
            @endif
        </article>
    </section>
@endsection
