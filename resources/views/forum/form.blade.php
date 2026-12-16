@extends('layouts.app')

@section('title', $topic->exists ? __('ui.forum_edit_topic') : __('ui.forum_new_topic'))

@section('content')
    <section class="container-page py-8">
        <x-page-hero tone="rose" glyph="@" :title="$topic->exists ? __('ui.forum_edit_topic') : __('ui.forum_new_topic')" :back="[route('forum.index'), __('ui.forum_title')]" />
        <form method="POST" action="{{ $topic->exists ? route('forum.update', $topic) : route('forum.store') }}" class="card mx-auto mt-6 max-w-3xl space-y-4 sm:p-8">
            @csrf
            @if ($topic->exists)
                @method('PUT')
            @endif
            @include('auth.partials.form-errors')
            <label class="block text-sm font-medium text-slate-700">{{ __('ui.forum_category') }}
                <select name="category_id" required class="form-input mt-2 text-sm">
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((int) old('category_id', $topic->category_id) === $category->id)>{{ $category->localizedName() }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block text-sm font-medium text-slate-700">{{ __('ui.forum_topic_title') }}
                <input type="text" name="title" value="{{ old('title', $topic->title) }}" required minlength="5" maxlength="180" class="form-input mt-2 text-sm">
            </label>
            <label class="block text-sm font-medium text-slate-700">{{ __('ui.forum_topic_body') }}
                <textarea name="body" rows="10" required minlength="10" maxlength="20000" class="form-input mt-2 text-sm">{{ old('body', $topic->body) }}</textarea>
            </label>
            <label class="block text-sm font-medium text-slate-700">{{ __('ui.forum_tags') }}
                <input type="text" name="tags" value="{{ is_array(old('tags', $topic->tags)) ? implode(', ', old('tags', $topic->tags)) : old('tags') }}" class="form-input mt-2 text-sm" placeholder="laravel, php">
            </label>
            <button type="submit" class="btn-primary">{{ __('ui.forum_publish') }}</button>
        </form>
    </section>
@endsection
