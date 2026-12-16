@extends('layouts.app')

@section('title', $mode === 'create' ? __('ui.create_challenge') : __('ui.edit_challenge'))

@section('content')
    <section class="container-page py-8"><div class="mx-auto max-w-4xl">
        <a href="{{ route('challenge-management.index') }}" class="text-sm font-medium text-slate-600 hover:text-slate-900">← {{ __('ui.back_to_management') }}</a>
        <div class="mt-5">
            <h1 class="sr-only">{{ $mode === 'create' ? __('ui.create_challenge') : __('ui.edit_challenge') }}</h1>
            <p class="text-slate-500">{{ __('ui.challenge_draft_help') }}</p>
        </div>

        @if ($challenge->review_notes)
            <aside class="mt-6 rounded-lg border border-amber-200 bg-amber-50 p-4">
                <h2 class="text-sm font-semibold text-amber-700">{{ __('ui.reviewer_notes') }}</h2>
                <p class="mt-2 whitespace-pre-line text-sm leading-6 text-amber-900">{{ $challenge->review_notes }}</p>
            </aside>
        @endif

        <form method="POST" action="{{ $mode === 'create' ? route('challenge-management.store') : route('challenge-management.update', $challenge) }}" class="mt-8 space-y-6 card sm:p-8">
            @csrf
            @if ($mode === 'edit')
                @method('PUT')
            @endif

            <div class="grid gap-5 sm:grid-cols-2">
                <label class="block text-sm font-medium text-slate-700 sm:col-span-2">{{ __('ui.challenge_title') }}
                    <input type="text" name="title" value="{{ old('title', $challenge->title) }}" required maxlength="180" class="form-input mt-2 text-sm">
                </label>
                <label class="block text-sm font-medium text-slate-700 sm:col-span-2">{{ __('ui.challenge_slug') }}
                    <input type="text" name="slug" value="{{ old('slug', $challenge->slug) }}" required maxlength="180" pattern="[A-Za-z0-9_-]+" class="form-input mt-2 text-sm">
                </label>
                <label class="block text-sm font-medium text-slate-700">{{ __('ui.category') }}
                    <select name="category_id" required class="form-input mt-2 text-sm">
                        <option value="">{{ __('ui.select_category') }}</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((string) old('category_id', $challenge->category_id) === (string) $category->id)>{{ $category->localizedName() }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block text-sm font-medium text-slate-700">{{ __('ui.difficulty') }}
                    <select name="difficulty" required class="form-input mt-2 text-sm">
                        @foreach ($difficulties as $difficulty)
                            <option value="{{ $difficulty }}" @selected(old('difficulty', $challenge->difficulty ?: 'beginner') === $difficulty)>{{ __('ui.level_'.$difficulty) }}</option>
                        @endforeach
                    </select>
                </label>
            </div>

            <label class="block text-sm font-medium text-slate-700">{{ __('ui.challenge_summary') }}
                <textarea name="summary" rows="3" required maxlength="500" class="form-input mt-2 text-sm">{{ old('summary', $challenge->summary) }}</textarea>
            </label>
            <label class="block text-sm font-medium text-slate-700">{{ __('ui.challenge_instructions') }}
                <textarea name="instructions" rows="10" required maxlength="30000" class="form-input mt-2 text-sm">{{ old('instructions', $challenge->instructions) }}</textarea>
            </label>
            <div class="grid gap-5 sm:grid-cols-2">
                <label class="block text-sm font-medium text-slate-700">{{ __('ui.challenge_time_limit_ms') }}
                    <input type="number" name="time_limit_ms" value="{{ old('time_limit_ms', $challenge->time_limit_ms ?? 2000) }}" min="200" max="15000" class="form-input mt-2 text-sm">
                </label>
                <label class="block text-sm font-medium text-slate-700">{{ __('ui.challenge_memory_limit_kb') }}
                    <input type="number" name="memory_limit_kb" value="{{ old('memory_limit_kb', $challenge->memory_limit_kb ?? 128000) }}" min="16000" max="512000" class="form-input mt-2 text-sm">
                </label>
            </div>

            <fieldset>
                <legend class="text-sm font-medium text-slate-700">{{ __('ui.challenge_languages_title') }}</legend>
                <p class="mt-1 text-xs text-slate-500">{{ __('ui.challenge_languages_help') }}</p>
                <div class="mt-4 overflow-hidden rounded-lg border border-slate-200" data-lang-tabs>
                    <div class="flex flex-wrap gap-1 border-b border-slate-200 bg-slate-50 p-1.5" role="tablist">
                        @foreach ($languageConfig as $key => $language)
                            @php $filled = filled(old('languages.'.$key.'.driver_code', $languageRows[$key]->driver_code ?? '')); @endphp
                            <button type="button" class="ws-tab" role="tab" data-lang-tab="{{ $key }}" data-filled="{{ $filled ? '1' : '0' }}" aria-selected="false">
                                {{ $language['label'] }}
                                <span data-lang-dot="{{ $key }}" title="{{ __('ui.challenge_language_filled') }}" class="ml-1.5 h-1.5 w-1.5 rounded-full bg-amber-500 {{ $filled ? '' : 'hidden' }}"></span>
                            </button>
                        @endforeach
                    </div>
                    @foreach ($languageConfig as $key => $language)
                        <div class="space-y-4 p-4" role="tabpanel" data-lang-panel="{{ $key }}">
                            <h3 class="eyebrow !text-slate-500">{{ $language['label'] }}</h3>
                            <label class="block text-xs font-medium text-slate-700">{{ __('ui.challenge_language_starter') }}
                                <textarea name="languages[{{ $key }}][starter_code]" rows="8" spellcheck="false" maxlength="30000" wrap="off" class="form-input mt-1 bg-slate-50 font-mono text-xs leading-5">{{ old('languages.'.$key.'.starter_code', $languageRows[$key]->starter_code ?? '') }}</textarea>
                            </label>
                            <label class="block text-xs font-medium text-slate-700">{{ __('ui.challenge_language_driver') }}
                                <textarea name="languages[{{ $key }}][driver_code]" rows="12" spellcheck="false" maxlength="60000" wrap="off" @if ($errors->has('languages.'.$key.'.driver_code')) data-has-error @endif class="form-input mt-1 bg-slate-50 font-mono text-xs leading-5">{{ old('languages.'.$key.'.driver_code', $languageRows[$key]->driver_code ?? '') }}</textarea>
                            </label>
                            <p class="rounded-md border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-900">{{ __('ui.challenge_driver_hint') }}</p>
                        </div>
                    @endforeach
                </div>
            </fieldset>

            <fieldset>
                <legend class="text-sm font-medium text-slate-700">{{ __('ui.challenge_tests_title') }}</legend>
                <p class="mt-1 text-xs text-slate-500">{{ __('ui.challenge_tests_help') }}</p>
                @php
                    $oldTests = old('tests');
                    $rows = $oldTests !== null
                        ? array_values($oldTests)
                        : $testRows->map(fn ($test) => ['input' => $test->input, 'expected_output' => $test->expected_output, 'is_sample' => $test->is_sample])->all();
                    if ($rows === []) {
                        $rows = [['input' => '', 'expected_output' => '', 'is_sample' => true]];
                    }
                    $testRow = function (string $index, array $row, string $number) {
                        return view('challenges.manage.partials.test-row', ['index' => $index, 'row' => $row, 'number' => $number])->render();
                    };
                @endphp
                <div class="mt-4" data-test-rows data-next-index="{{ count($rows) }}">
                    <div class="space-y-3" data-test-list>
                        @foreach ($rows as $index => $row)
                            {!! $testRow((string) $index, $row, (string) ($index + 1)) !!}
                        @endforeach
                    </div>
                    <template data-test-template>{!! $testRow('__INDEX__', ['input' => '', 'expected_output' => '', 'is_sample' => false], '') !!}</template>
                    <button type="button" class="btn-secondary mt-3" data-test-add>+ {{ __('ui.challenge_test_add') }}</button>
                </div>
            </fieldset>
            <fieldset>
                <legend class="text-sm font-medium text-slate-700">{{ __('ui.technologies') }}</legend>
                <p class="mt-1 text-xs text-slate-500">{{ __('ui.challenge_technology_help') }}</p>
                @php($selectedTechnologyIds = collect(old('technology_ids', $challenge->technologies->modelKeys()))->map(fn ($id) => (int) $id)->all())
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    @foreach ($technologyGroups as $group => $technologies)
                        <div class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                            <h3 class="eyebrow !text-slate-500">{{ __('ui.tech_category_'.$group) }}</h3>
                            <div class="mt-3 grid grid-cols-2 gap-2">
                                @foreach ($technologies as $technology)
                                    <label class="flex items-center gap-2 text-sm text-slate-700">
                                        <input type="checkbox" name="technology_ids[]" value="{{ $technology->id }}" @checked(in_array($technology->id, $selectedTechnologyIds, true)) class="rounded border-slate-200 bg-slate-50 text-slate-900 focus:ring-slate-400">
                                        <span>{{ $technology->name }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </fieldset>

            <div>
                <input type="hidden" name="is_premium" value="0">
                <label class="flex items-center gap-3 text-sm font-medium text-slate-700">
                    <input type="checkbox" name="is_premium" value="1" @checked((bool) old('is_premium', $challenge->is_premium ?? false)) class="rounded border-slate-200 bg-slate-50 text-slate-900 focus:ring-slate-400">
                    {{ __('ui.premium_challenge') }}
                </label>
            </div>

            @include('auth.partials.form-errors')

            <div class="flex flex-col gap-3 border-t border-slate-200 pt-5 sm:flex-row sm:items-center sm:justify-between">
                <a href="{{ route('challenge-management.index') }}" class="text-center text-sm font-semibold text-slate-500 hover:text-slate-900">{{ __('ui.cancel') }}</a>
                <div class="flex flex-col gap-3 sm:flex-row">
                    @if ($mode === 'edit' && $challenge->status === 'draft')
                        <button type="submit" form="submit-review-form" class="rounded-md border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-900 shadow-sm transition hover:bg-slate-100">{{ __('ui.send_for_review') }}</button>
                    @endif
                    <button type="submit" class="btn-primary">{{ __('ui.save_draft') }}</button>
                </div>
            </div>
        </form>
        @if ($mode === 'edit' && $challenge->status === 'draft')
            <form id="submit-review-form" method="POST" action="{{ route('challenge-management.submit-review', $challenge) }}">@csrf</form>
        @endif
    </div>
    </section>
@endsection

@push('scripts')
    @vite('resources/js/challenge-form.js')
@endpush
