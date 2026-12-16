@extends('layouts.app')

@section('title', $material->title)

@section('content')
    <section class="container-page py-8">
        <x-page-hero tone="mint" glyph="Aa" :title="$material->title" :text="$material->summary" :back="[route('academy.index'), __('ui.back_to_academy')]">
            <x-slot:meta>
                <span class="chip border-stone-200 bg-white">{{ $material->category->localizedName() }}</span>
                <span class="chip border-stone-200 bg-white font-mono">{{ __('ui.material_type_'.$material->type) }}</span>
                <span class="chip border-stone-200 bg-white font-mono">{{ __('ui.content_language_'.$material->language) }}</span>
                <span class="chip border-stone-200 bg-white font-mono">{{ __('ui.level_'.$material->level) }}</span>
            </x-slot:meta>
            @auth
                <form action="{{ route($isBookmarked ? 'academy.unbookmark' : 'academy.bookmark', $material) }}" method="POST">
                    @csrf
                    @if ($isBookmarked)
                        @method('DELETE')
                    @endif
                    <button class="btn-secondary" type="submit">{{ $isBookmarked ? '★ '.__('ui.remove_bookmark') : '☆ '.__('ui.save_bookmark') }}</button>
                </form>
            @endauth
        </x-page-hero>

        <div class="mt-6 grid gap-6 lg:grid-cols-[minmax(0,1fr)_18rem] lg:items-start">
            <article class="card sm:p-9">
                <div class="prose-text mx-auto max-w-3xl">{{ $material->content }}</div>
                @if ($material->external_url)
                    <a href="{{ $material->external_url }}" target="_blank" rel="noopener noreferrer" class="btn-primary mt-8">{{ __('ui.open_learning_resource') }} <span aria-hidden="true">↗</span></a>
                @endif
            </article>

            <aside class="card space-y-4 p-5 lg:sticky lg:top-24">
                <div>
                    <p class="font-mono text-xs uppercase tracking-wider text-stone-500">{{ __('ui.content_author') }}</p>
                    <p class="mt-2 flex items-center gap-2 font-semibold text-slate-800">
                        <span class="flex h-8 w-8 items-center justify-center rounded-full border border-stone-200 bg-stone-100 font-mono text-sm text-stone-950">{{ mb_strtoupper(mb_substr($material->author->username ?: $material->author->name, 0, 1)) }}</span>
                        {{ $material->author->username ?: $material->author->name }}
                    </p>
                </div>
                @if ($material->tags)
                    <div class="border-t border-slate-200 pt-4">
                        <div class="flex flex-wrap gap-1.5">
                            @foreach ($material->tags as $tag)
                                <span class="tag">#{{ $tag }}</span>
                            @endforeach
                        </div>
                    </div>
                @endif
            </aside>
        </div>
    </section>
@endsection
