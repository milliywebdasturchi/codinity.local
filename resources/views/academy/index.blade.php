@extends('layouts.app')

@section('title', __('ui.academy_title'))

@section('content')
    <section class="mx-auto max-w-7xl px-5 py-12 lg:px-8">
        <div class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-sm font-bold uppercase tracking-[.18em] text-blue-300">{{ __('ui.academy_eyebrow') }}</p>
                <h1 class="mt-3 text-3xl font-extrabold text-white sm:text-4xl">{{ __('ui.academy_title') }}</h1>
                <p class="mt-3 max-w-2xl text-slate-400">{{ __('ui.academy_intro') }}</p>
            </div>
            @can('viewAny', \App\Models\LearningMaterial::class)
                <a href="{{ route('academy-management.index') }}" class="rounded-xl border border-white/10 px-5 py-3 text-center text-sm font-bold text-slate-200 hover:bg-white/5">{{ __('ui.manage_academy') }}</a>
            @endcan
        </div>

        <form method="GET" action="{{ route('academy.index') }}" class="mt-8 grid gap-4 rounded-2xl border border-white/10 bg-slate-900/70 p-5 md:grid-cols-2 xl:grid-cols-6">
            <label class="block text-sm font-medium text-slate-300 xl:col-span-2">{{ __('ui.search') }}
                <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="100" class="form-input mt-2 text-sm" placeholder="{{ __('ui.search_learning') }}">
            </label>
            <label class="block text-sm font-medium text-slate-300">{{ __('ui.category') }}
                <select name="category" class="form-input mt-2 text-sm">
                    <option value="">{{ __('ui.all_categories') }}</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->slug }}" @selected(($filters['category'] ?? '') === $category->slug)>{{ $category->localizedName() }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block text-sm font-medium text-slate-300">{{ __('ui.content_language') }}
                <select name="language" class="form-input mt-2 text-sm">
                    <option value="">{{ __('ui.all_languages') }}</option>
                    @foreach ($languages as $language)
                        <option value="{{ $language }}" @selected(($filters['language'] ?? '') === $language)>{{ __('ui.content_language_'.$language) }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block text-sm font-medium text-slate-300">{{ __('ui.difficulty') }}
                <select name="level" class="form-input mt-2 text-sm">
                    <option value="">{{ __('ui.any_difficulty') }}</option>
                    @foreach ($levels as $level)
                        <option value="{{ $level }}" @selected(($filters['level'] ?? '') === $level)>{{ __('ui.level_'.$level) }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block text-sm font-medium text-slate-300">{{ __('ui.material_type') }}
                <select name="type" class="form-input mt-2 text-sm">
                    <option value="">{{ __('ui.all_material_types') }}</option>
                    @foreach ($types as $type)
                        <option value="{{ $type }}" @selected(($filters['type'] ?? '') === $type)>{{ __('ui.material_type_'.$type) }}</option>
                    @endforeach
                </select>
            </label>
            <div class="flex items-end gap-3 xl:col-span-6">
                <button type="submit" class="rounded-xl bg-codinity-blue px-5 py-3 text-sm font-bold text-white">{{ __('ui.apply_filters') }}</button>
                <a href="{{ route('academy.index') }}" class="rounded-xl border border-white/10 px-4 py-3 text-sm font-semibold text-slate-300">{{ __('ui.clear_filters') }}</a>
            </div>
        </form>

        <p class="mt-6 text-sm text-slate-500">{{ __('ui.learning_results', ['count' => $materials->total()]) }}</p>
        <div class="mt-4 grid gap-5 md:grid-cols-2 xl:grid-cols-3">
            @forelse ($materials as $material)
                <article class="flex flex-col rounded-2xl border border-white/10 bg-slate-900/70 p-6">
                    <div class="flex flex-wrap gap-2">
                        <span class="rounded-full border border-white/10 px-3 py-1 text-xs text-slate-300">{{ $material->category->localizedName() }}</span>
                        <span class="rounded-full bg-blue-400/10 px-3 py-1 text-xs text-blue-200">{{ __('ui.material_type_'.$material->type) }}</span>
                    </div>
                    <h2 class="mt-4 text-xl font-bold text-white">
                        <a href="{{ route('academy.show', $material) }}" class="hover:text-blue-200">{{ $material->title }}</a>
                    </h2>
                    <p class="mt-2 flex-1 text-sm leading-6 text-slate-400">{{ $material->summary }}</p>
                    <div class="mt-4 flex flex-wrap gap-2 text-xs text-slate-500">
                        <span>{{ __('ui.content_language_'.$material->language) }}</span>
                        <span>· {{ __('ui.level_'.$material->level) }}</span>
                        @foreach ($material->tags ?? [] as $tag)
                            <span class="rounded bg-slate-950/70 px-2 py-1">#{{ $tag }}</span>
                        @endforeach
                    </div>
                    <a href="{{ route('academy.show', $material) }}" class="mt-5 text-sm font-bold text-codinity-blue">{{ __('ui.view_material') }} →</a>
                </article>
            @empty
                <div class="rounded-2xl border border-dashed border-white/15 bg-slate-900/40 px-6 py-12 text-center md:col-span-2 xl:col-span-3">
                    <h2 class="text-lg font-bold text-white">{{ __('ui.no_learning_materials') }}</h2>
                    <p class="mt-2 text-sm text-slate-400">{{ __('ui.no_learning_materials_help') }}</p>
                </div>
            @endforelse
        </div>
        <div class="mt-8">{{ $materials->links() }}</div>
    </section>
@endsection
