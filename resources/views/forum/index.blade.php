@extends('layouts.app')

@section('title', __('ui.forum_title'))

@section('content')
    <section class="container-page py-10">
        <x-page-hero tone="rose" glyph="@" :title="__('ui.forum_title')" :text="__('ui.forum_intro')">
                @can('moderate', \App\Models\ForumTopic::class)
                    <a href="{{ route('forum.reports') }}" class="btn-secondary">{{ __('ui.forum_reports') }}</a>
                @endcan
                @guest
                    <a href="{{ route('forum.create') }}" class="btn-primary">+ {{ __('ui.forum_new_topic') }}</a>
                @else
                    @can('create', \App\Models\ForumTopic::class)
                        <a href="{{ route('forum.create') }}" class="btn-primary">+ {{ __('ui.forum_new_topic') }}</a>
                    @endcan
                @endguest
        </x-page-hero>

        <div class="filter-layout">
            <aside class="filter-sidebar" aria-label="{{ __('ui.search') }}">
                <form method="GET" action="{{ route('forum.index') }}" class="card space-y-4 p-5">
                    <label class="block text-sm font-medium text-slate-700">{{ __('ui.search') }}
                        <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="100" class="field mt-2">
                    </label>
                    <label class="block text-sm font-medium text-slate-700">{{ __('ui.forum_category') }}
                        <select name="category" class="field mt-2">
                            <option value="">{{ __('ui.forum_all_categories') }}</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->slug }}" @selected(($filters['category'] ?? '') === $category->slug)>{{ $category->localizedName() }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="block text-sm font-medium text-slate-700">{{ __('ui.forum_sort') }}
                        <select name="sort" class="field mt-2">
                            @foreach (['active', 'newest', 'unanswered'] as $sort)
                                <option value="{{ $sort }}" @selected(($filters['sort'] ?? 'active') === $sort)>{{ __('ui.forum_sort_'.$sort) }}</option>
                            @endforeach
                        </select>
                    </label>
                    <div class="flex flex-col gap-2">
                        <button type="submit" class="btn-primary">{{ __('ui.apply_filters') }}</button>
                        <a href="{{ route('forum.index') }}" class="btn-secondary">{{ __('ui.clear_filters') }}</a>
                    </div>
                </form>
            </aside>

            <div class="min-w-0 flex-1">
            <div class="space-y-3">
                @forelse ($topics as $topic)
                    <article class="item-card flex-row items-start gap-4">
                        <span class="hidden h-11 w-11 shrink-0 items-center justify-center rounded-full border border-stone-200 bg-stone-100 font-mono text-sm font-semibold text-stone-950 sm:flex" aria-hidden="true">{{ mb_strtoupper(mb_substr($topic->author->username ?: $topic->author->name, 0, 1)) }}</span>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="chip chip-rose">{{ $topic->category->localizedName() }}</span>
                                @if ($topic->is_closed)
                                    <span class="chip font-mono">{{ __('ui.forum_closed') }}</span>
                                @endif
                                @if ($topic->helpful_reply_id)
                                    <span class="chip border border-emerald-200 bg-emerald-50 font-mono text-emerald-700">✓ {{ __('ui.forum_solved') }}</span>
                                @endif
                            </div>
                            <h2 class="mt-2 break-words">
                                <a href="{{ route('forum.show', $topic) }}" class="item-title">{{ $topic->title }}</a>
                            </h2>
                            <div class="meta mt-2">
                                <span class="font-medium text-slate-700">{{ $topic->author->username ?: $topic->author->name }}</span>
                                <time>{{ $topic->last_activity_at->format('d.m.Y H:i') }}</time>
                                @foreach ($topic->tags ?? [] as $tag)
                                    <span>#{{ $tag }}</span>
                                @endforeach
                            </div>
                        </div>
                        <span class="shrink-0 rounded-lg border border-stone-200 bg-stone-50 px-3 py-2 text-center">
                            <span class="block font-mono text-lg font-semibold leading-none text-stone-950">{{ $topic->replies_count }}</span>
                            <span class="mt-1 block text-[11px] text-slate-500">{{ __('ui.forum_replies_short') }}</span>
                        </span>
                    </article>
                @empty
                    <div class="empty-state">
                        <h2 class="section-title">{{ __('ui.forum_empty') }}</h2>
                        <p class="mt-2 text-sm text-slate-500">{{ __('ui.forum_empty_help') }}</p>
                    </div>
                @endforelse
            </div>
            <div class="mt-8">{{ $topics->links() }}</div>
            </div>
        </div>
    </section>
@endsection
