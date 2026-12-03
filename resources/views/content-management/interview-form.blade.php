@extends('layouts.app')

@section('title', $question->exists ? __('ui.edit_interview_question') : __('ui.create_interview_question'))

@section('content')
    <section class="mx-auto max-w-4xl px-5 py-12 lg:px-8">
        <h1 class="text-3xl font-extrabold text-white">{{ $question->exists ? __('ui.edit_interview_question') : __('ui.create_interview_question') }}</h1>
        <form action="{{ $question->exists ? route('interview-management.update', $question) : route('interview-management.store') }}" method="POST" class="mt-6 space-y-5 rounded-2xl border border-white/10 bg-slate-900/70 p-6">
            @csrf
            @if ($question->exists)
                @method('PUT')
            @endif
            <label class="block text-sm font-medium text-slate-300">{{ __('ui.interview_question') }}
                <textarea name="question" rows="3" required maxlength="5000" class="form-input mt-2">{{ old('question', $question->question) }}</textarea>
            </label>
            <label class="block text-sm font-medium text-slate-300">{{ __('ui.content_slug') }}
                <input name="slug" value="{{ old('slug', $question->slug) }}" required maxlength="255" class="form-input mt-2">
            </label>
            <label class="block text-sm font-medium text-slate-300">{{ __('ui.category') }}
                <select name="category_id" required class="form-input mt-2">
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) old('category_id', $question->category_id) === (string) $category->id)>{{ $category->localizedName() }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block text-sm font-medium text-slate-300">{{ __('ui.interview_answer') }}
                <textarea name="answer" rows="8" required maxlength="20000" class="form-input mt-2">{{ old('answer', $question->answer) }}</textarea>
            </label>
            <label class="block text-sm font-medium text-slate-300">{{ __('ui.interview_explanation') }}
                <textarea name="explanation" rows="6" maxlength="20000" class="form-input mt-2">{{ old('explanation', $question->explanation) }}</textarea>
            </label>
            <div class="grid gap-4 sm:grid-cols-2">
                <label class="block text-sm font-medium text-slate-300">{{ __('ui.difficulty') }}
                    <select name="difficulty" required class="form-input mt-2">
                        @foreach ($difficulties as $difficulty)
                            <option value="{{ $difficulty }}" @selected(old('difficulty', $question->difficulty) === $difficulty)>{{ __('ui.level_'.$difficulty) }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block text-sm font-medium text-slate-300">{{ __('ui.content_status') }}
                    <select name="status" required class="form-input mt-2">
                        @foreach ($statuses as $status)
                            <option value="{{ $status }}" @selected(old('status', $question->status ?: 'draft') === $status)>{{ __('ui.content_status_'.$status) }}</option>
                        @endforeach
                    </select>
                </label>
            </div>
            <label class="block text-sm font-medium text-slate-300">{{ __('ui.content_tags') }}
                <input name="tags" value="{{ old('tags', implode(', ', $question->tags ?? [])) }}" class="form-input mt-2">
            </label>
            @include('auth.partials.form-errors')
            <button type="submit" class="rounded-xl bg-codinity-blue px-5 py-3 text-sm font-bold text-white">{{ __('ui.save_content') }}</button>
            @if ($question->exists && $question->status !== 'archived')
                <button form="archive-question" type="submit" class="ml-2 rounded-xl border border-red-400/20 px-5 py-3 text-sm font-semibold text-red-200">{{ __('ui.archive_content') }}</button>
            @endif
        </form>
        @if ($question->exists && $question->status !== 'archived')
            <form id="archive-question" action="{{ route('interview-management.archive', $question) }}" method="POST" class="hidden">@csrf</form>
        @endif
    </section>
@endsection
