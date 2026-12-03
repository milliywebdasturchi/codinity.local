@extends('layouts.app')

@section('title', $mode === 'create' ? __('ui.create_challenge') : __('ui.edit_challenge'))

@section('content')
    <section class="mx-auto max-w-4xl px-5 py-12 lg:px-8">
        <a href="{{ route('challenge-management.index') }}" class="text-sm font-semibold text-codinity-blue hover:text-blue-200">← {{ __('ui.back_to_management') }}</a>
        <div class="mt-5">
            <span class="text-sm font-bold uppercase tracking-[.18em] text-blue-300">{{ __('ui.challenge_management') }}</span>
            <h1 class="mt-3 text-3xl font-extrabold text-white">{{ $mode === 'create' ? __('ui.create_challenge') : __('ui.edit_challenge') }}</h1>
            <p class="mt-3 text-slate-400">{{ __('ui.challenge_draft_help') }}</p>
        </div>

        @if ($challenge->review_notes)
            <aside class="mt-6 rounded-xl border border-amber-400/20 bg-amber-400/10 p-4">
                <h2 class="text-sm font-bold text-amber-200">{{ __('ui.reviewer_notes') }}</h2>
                <p class="mt-2 whitespace-pre-line text-sm leading-6 text-amber-100/80">{{ $challenge->review_notes }}</p>
            </aside>
        @endif

        <form method="POST" action="{{ $mode === 'create' ? route('challenge-management.store') : route('challenge-management.update', $challenge) }}" class="mt-8 space-y-6 rounded-2xl border border-white/10 bg-slate-900/70 p-5 sm:p-8">
            @csrf
            @if ($mode === 'edit')
                @method('PUT')
            @endif

            <div class="grid gap-5 sm:grid-cols-2">
                <label class="block text-sm font-medium text-slate-300 sm:col-span-2">{{ __('ui.challenge_title') }}
                    <input type="text" name="title" value="{{ old('title', $challenge->title) }}" required maxlength="180" class="form-input mt-2 text-sm">
                </label>
                <label class="block text-sm font-medium text-slate-300 sm:col-span-2">{{ __('ui.challenge_slug') }}
                    <input type="text" name="slug" value="{{ old('slug', $challenge->slug) }}" required maxlength="180" pattern="[A-Za-z0-9_-]+" class="form-input mt-2 text-sm">
                </label>
                <label class="block text-sm font-medium text-slate-300">{{ __('ui.category') }}
                    <select name="category_id" required class="form-input mt-2 text-sm">
                        <option value="">{{ __('ui.select_category') }}</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((string) old('category_id', $challenge->category_id) === (string) $category->id)>{{ $category->localizedName() }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block text-sm font-medium text-slate-300">{{ __('ui.difficulty') }}
                    <select name="difficulty" required class="form-input mt-2 text-sm">
                        @foreach ($difficulties as $difficulty)
                            <option value="{{ $difficulty }}" @selected(old('difficulty', $challenge->difficulty ?: 'beginner') === $difficulty)>{{ __('ui.level_'.$difficulty) }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block text-sm font-medium text-slate-300">{{ __('ui.challenge_format') }}
                    <select name="format" required class="form-input mt-2 text-sm">
                        @foreach ($formats as $format)
                            <option value="{{ $format }}" @selected(old('format', $challenge->format ?: 'independent') === $format)>{{ __('ui.format_'.$format) }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block text-sm font-medium text-slate-300">{{ __('ui.estimated_hours') }}
                    <input type="number" name="estimated_hours" value="{{ old('estimated_hours', $challenge->estimated_hours) }}" min="1" max="1000" class="form-input mt-2 text-sm">
                </label>
                <label class="block text-sm font-medium text-slate-300">{{ __('ui.challenge_starts_at') }}
                    <input type="datetime-local" name="starts_at" value="{{ old('starts_at', $challenge->starts_at?->format('Y-m-d\TH:i')) }}" class="form-input mt-2 text-sm">
                </label>
                <label class="block text-sm font-medium text-slate-300">{{ __('ui.challenge_ends_at') }}
                    <input type="datetime-local" name="ends_at" value="{{ old('ends_at', $challenge->ends_at?->format('Y-m-d\TH:i')) }}" class="form-input mt-2 text-sm">
                </label>
            </div>

            <label class="block text-sm font-medium text-slate-300">{{ __('ui.challenge_summary') }}
                <textarea name="summary" rows="3" required maxlength="500" class="form-input mt-2 text-sm">{{ old('summary', $challenge->summary) }}</textarea>
            </label>
            <label class="block text-sm font-medium text-slate-300">{{ __('ui.challenge_instructions') }}
                <textarea name="instructions" rows="10" required maxlength="30000" class="form-input mt-2 text-sm">{{ old('instructions', $challenge->instructions) }}</textarea>
            </label>
            <label class="block text-sm font-medium text-slate-300">{{ __('ui.evaluation_criteria') }}
                <textarea name="evaluation_criteria" rows="5" maxlength="10000" class="form-input mt-2 text-sm">{{ old('evaluation_criteria', $challenge->evaluation_criteria) }}</textarea>
            </label>

            <fieldset>
                <legend class="text-sm font-medium text-slate-300">{{ __('ui.technologies') }}</legend>
                <p class="mt-1 text-xs text-slate-500">{{ __('ui.challenge_technology_help') }}</p>
                @php($selectedTechnologyIds = collect(old('technology_ids', $challenge->technologies->modelKeys()))->map(fn ($id) => (int) $id)->all())
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    @foreach ($technologyGroups as $group => $technologies)
                        <div class="rounded-xl border border-white/10 bg-slate-950/40 p-4">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ __('ui.tech_category_'.$group) }}</h3>
                            <div class="mt-3 grid grid-cols-2 gap-2">
                                @foreach ($technologies as $technology)
                                    <label class="flex items-center gap-2 text-sm text-slate-300">
                                        <input type="checkbox" name="technology_ids[]" value="{{ $technology->id }}" @checked(in_array($technology->id, $selectedTechnologyIds, true)) class="rounded border-white/20 bg-slate-950 text-blue-500 focus:ring-blue-500">
                                        <span>{{ $technology->name }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </fieldset>

            <fieldset>
                <legend class="text-sm font-medium text-slate-300">{{ __('ui.challenge_resources') }}</legend>
                <p class="mt-1 text-xs text-slate-500">{{ __('ui.challenge_resources_help') }}</p>
                <div class="mt-3 grid gap-3 sm:grid-cols-2">
                    @foreach (range(0, 3) as $index)
                        <input type="url" name="resources[]" value="{{ old('resources.'.$index, $challenge->resources[$index] ?? '') }}" maxlength="2048" placeholder="https://..." class="form-input text-sm" aria-label="{{ __('ui.challenge_resource_number', ['number' => $index + 1]) }}">
                    @endforeach
                </div>
            </fieldset>

            <div>
                <input type="hidden" name="is_premium" value="0">
                <label class="flex items-center gap-3 text-sm font-medium text-slate-300">
                    <input type="checkbox" name="is_premium" value="1" @checked((bool) old('is_premium', $challenge->is_premium ?? false)) class="rounded border-white/20 bg-slate-950 text-blue-500 focus:ring-blue-500">
                    {{ __('ui.premium_challenge') }}
                </label>
            </div>

            @include('auth.partials.form-errors')

            <div class="flex flex-col gap-3 border-t border-white/10 pt-5 sm:flex-row sm:items-center sm:justify-between">
                <a href="{{ route('challenge-management.index') }}" class="text-center text-sm font-semibold text-slate-400 hover:text-white">{{ __('ui.cancel') }}</a>
                <div class="flex flex-col gap-3 sm:flex-row">
                    @if ($mode === 'edit' && $challenge->status === 'draft')
                        <button type="submit" form="submit-review-form" class="rounded-xl border border-blue-400/30 px-5 py-3 text-sm font-bold text-blue-200 transition hover:bg-blue-400/10">{{ __('ui.send_for_review') }}</button>
                    @endif
                    <button type="submit" class="rounded-xl bg-codinity-blue px-5 py-3 text-sm font-bold text-white transition hover:brightness-110">{{ __('ui.save_draft') }}</button>
                </div>
            </div>
        </form>
        @if ($mode === 'edit' && $challenge->status === 'draft')
            <form id="submit-review-form" method="POST" action="{{ route('challenge-management.submit-review', $challenge) }}">@csrf</form>
        @endif
    </section>
@endsection
