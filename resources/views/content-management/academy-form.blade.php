@extends('layouts.app')

@section('title', $material->exists ? __('ui.edit_learning_material') : __('ui.create_learning_material'))

@section('content')
    <section class="mx-auto max-w-4xl px-5 py-12 lg:px-8">
        <h1 class="text-3xl font-extrabold text-white">{{ $material->exists ? __('ui.edit_learning_material') : __('ui.create_learning_material') }}</h1>
        <form action="{{ $material->exists ? route('academy-management.update', $material) : route('academy-management.store') }}" method="POST" class="mt-6 space-y-5 rounded-2xl border border-white/10 bg-slate-900/70 p-6">
            @csrf
            @if ($material->exists)
                @method('PUT')
            @endif
            <label class="block text-sm font-medium text-slate-300">{{ __('ui.content_title') }}
                <input name="title" value="{{ old('title', $material->title) }}" required maxlength="180" class="form-input mt-2">
            </label>
            <label class="block text-sm font-medium text-slate-300">{{ __('ui.content_slug') }}
                <input name="slug" value="{{ old('slug', $material->slug) }}" required maxlength="255" class="form-input mt-2">
            </label>
            <label class="block text-sm font-medium text-slate-300">{{ __('ui.category') }}
                <select name="category_id" required class="form-input mt-2">
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) old('category_id', $material->category_id) === (string) $category->id)>{{ $category->localizedName() }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block text-sm font-medium text-slate-300">{{ __('ui.content_summary') }}
                <textarea name="summary" rows="3" required maxlength="500" class="form-input mt-2">{{ old('summary', $material->summary) }}</textarea>
            </label>
            <label class="block text-sm font-medium text-slate-300">{{ __('ui.content_body') }}
                <textarea name="content" rows="12" required maxlength="50000" class="form-input mt-2">{{ old('content', $material->content) }}</textarea>
            </label>
            <div class="grid gap-4 sm:grid-cols-2">
                <label class="block text-sm font-medium text-slate-300">{{ __('ui.material_type') }}
                    <select name="type" required class="form-input mt-2">
                        @foreach ($types as $type)
                            <option value="{{ $type }}" @selected(old('type', $material->type) === $type)>{{ __('ui.material_type_'.$type) }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block text-sm font-medium text-slate-300">{{ __('ui.content_language') }}
                    <select name="language" required class="form-input mt-2">
                        @foreach ($languages as $language)
                            <option value="{{ $language }}" @selected(old('language', $material->language) === $language)>{{ __('ui.content_language_'.$language) }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block text-sm font-medium text-slate-300">{{ __('ui.difficulty') }}
                    <select name="level" required class="form-input mt-2">
                        @foreach ($levels as $level)
                            <option value="{{ $level }}" @selected(old('level', $material->level) === $level)>{{ __('ui.level_'.$level) }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block text-sm font-medium text-slate-300">{{ __('ui.content_status') }}
                    <select name="status" required class="form-input mt-2">
                        @foreach ($statuses as $status)
                            <option value="{{ $status }}" @selected(old('status', $material->status ?: 'draft') === $status)>{{ __('ui.content_status_'.$status) }}</option>
                        @endforeach
                    </select>
                </label>
            </div>
            <label class="block text-sm font-medium text-slate-300">{{ __('ui.content_tags') }}
                <input name="tags" value="{{ old('tags', implode(', ', $material->tags ?? [])) }}" class="form-input mt-2">
            </label>
            <label class="block text-sm font-medium text-slate-300">{{ __('ui.external_resource_url') }}
                <input type="url" name="external_url" value="{{ old('external_url', $material->external_url) }}" maxlength="2048" class="form-input mt-2">
            </label>
            @include('auth.partials.form-errors')
            <button type="submit" class="rounded-xl bg-codinity-blue px-5 py-3 text-sm font-bold text-white">{{ __('ui.save_content') }}</button>
            @if ($material->exists && $material->status !== 'archived')
                <button form="archive-material" type="submit" class="ml-2 rounded-xl border border-red-400/20 px-5 py-3 text-sm font-semibold text-red-200">{{ __('ui.archive_content') }}</button>
            @endif
        </form>
        @if ($material->exists && $material->status !== 'archived')
            <form id="archive-material" action="{{ route('academy-management.archive', $material) }}" method="POST" class="hidden">@csrf</form>
        @endif
    </section>
@endsection
