@extends('layouts.app')

@section('title', __('ui.academy_title'))

@section('content')
    <section class="container-page py-10">
        <x-page-hero tone="mint" glyph="Aa" :eyebrow="__('ui.academy_eyebrow')" :title="__('ui.academy_title')" :text="__('ui.academy_intro')">
            @can('viewAny', \App\Models\LearningMaterial::class)
                <a href="{{ route('academy-management.index') }}" class="btn-secondary">{{ __('ui.manage_academy') }}</a>
            @endcan
        </x-page-hero>

        <div class="filter-layout">
            <aside class="filter-sidebar" aria-label="{{ __('ui.search') }}">
                <form method="GET" action="{{ route('academy.index') }}" class="card space-y-4 p-5">
                    <label class="block text-sm font-medium text-slate-700">{{ __('ui.search') }}
                        <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="100" class="field mt-2" placeholder="{{ __('ui.search_learning') }}">
                    </label>
                    <label class="block text-sm font-medium text-slate-700">{{ __('ui.category') }}
                        <select name="category" class="field mt-2">
                            <option value="">{{ __('ui.all_categories') }}</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->slug }}" @selected(($filters['category'] ?? '') === $category->slug)>{{ $category->localizedName() }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="block text-sm font-medium text-slate-700">{{ __('ui.content_language') }}
                        <select name="language" class="field mt-2">
                            <option value="">{{ __('ui.all_languages') }}</option>
                            @foreach ($languages as $language)
                                <option value="{{ $language }}" @selected(($filters['language'] ?? '') === $language)>{{ __('ui.content_language_'.$language) }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="block text-sm font-medium text-slate-700">{{ __('ui.difficulty') }}
                        <select name="level" class="field mt-2">
                            <option value="">{{ __('ui.any_difficulty') }}</option>
                            @foreach ($levels as $level)
                                <option value="{{ $level }}" @selected(($filters['level'] ?? '') === $level)>{{ __('ui.level_'.$level) }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="block text-sm font-medium text-slate-700">{{ __('ui.material_type') }}
                        <select name="type" class="field mt-2">
                            <option value="">{{ __('ui.all_material_types') }}</option>
                            @foreach ($types as $type)
                                <option value="{{ $type }}" @selected(($filters['type'] ?? '') === $type)>{{ __('ui.material_type_'.$type) }}</option>
                            @endforeach
                        </select>
                    </label>
                    <div class="flex flex-col gap-2">
                        <button type="submit" class="btn-primary">{{ __('ui.apply_filters') }}</button>
                        <a href="{{ route('academy.index') }}" class="btn-secondary">{{ __('ui.clear_filters') }}</a>
                    </div>
                </form>
            </aside>

            <div class="min-w-0 flex-1">
                <div class="space-y-3">
                    @forelse ($materials as $material)
                        <article class="item-card flex-row gap-4">
                            <span class="hidden h-12 w-12 shrink-0 items-center justify-center rounded-md border border-stone-200 bg-stone-50 font-mono text-sm font-semibold text-stone-950 sm:flex" aria-hidden="true">{{ mb_strtoupper(mb_substr(__('ui.material_type_'.$material->type), 0, 2)) }}</span>
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="chip chip-sky">{{ $material->category->localizedName() }}</span>
                                    <span class="chip font-mono">{{ __('ui.material_type_'.$material->type) }}</span>
                                </div>
                                <h2 class="mt-3 break-words">
                                    <a href="{{ route('academy.show', $material) }}" class="item-title">{{ $material->title }}</a>
                                </h2>
                                <p class="mt-1 line-clamp-2 text-sm leading-6 text-slate-600">{{ $material->summary }}</p>
                                <div class="meta mt-3">
                                    <span>{{ __('ui.content_language_'.$material->language) }}</span>
                                    <span class="font-mono font-semibold text-stone-700">{{ __('ui.level_'.$material->level) }}</span>
                                    @foreach ($material->tags ?? [] as $tag)
                                        <span class="text-slate-500">#{{ $tag }}</span>
                                    @endforeach
                                </div>
                            </div>
                        </article>
                    @empty
                        <div class="empty-state">
                            <h2 class="section-title">{{ __('ui.no_learning_materials') }}</h2>
                            <p class="mt-2 text-sm text-slate-500">{{ __('ui.no_learning_materials_help') }}</p>
                        </div>
                    @endforelse
                </div>
            <div class="mt-8">{{ $materials->links() }}</div>
            </div>
        </div>
    </section>
@endsection
