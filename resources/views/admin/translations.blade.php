@extends('layouts.app')

@section('title', __('ui.admin_translations'))

@section('content')
    <section class="page">
        @include('admin.partials.heading', ['title' => __('ui.admin_translations')])
        <p class="mt-2 text-sm text-slate-500">{{ __('ui.admin_translations_help') }}</p>

        <div class="panel mt-4">
            <form method="GET" action="{{ route('admin.translations.index') }}" class="flex flex-wrap gap-3 border-b border-slate-200 p-4">
                <select name="locale" aria-label="{{ __('ui.admin_language') }}" class="field sm:w-28">
                    @foreach (['uz', 'ru'] as $item)
                        <option value="{{ $item }}" @selected($item === $locale)>{{ strtoupper($item) }}</option>
                    @endforeach
                </select>
                <input type="search" name="q" value="{{ $term }}" maxlength="100" aria-label="{{ __('ui.search') }}" placeholder="{{ __('ui.search') }}" class="field sm:w-72">
                <button class="btn-primary">{{ __('ui.search') }}</button>
            </form>
            <div class="divide-y divide-slate-200">
                @foreach ($lines as $key => $value)
                    <form method="POST" action="{{ route('admin.translations.update') }}" class="grid items-center gap-3 px-5 py-3 lg:grid-cols-[16rem_1fr_auto]">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="locale" value="{{ $locale }}">
                        <input type="hidden" name="key" value="{{ $key }}">
                        <span class="break-all text-sm text-slate-500">{{ $key }}</span>
                        <textarea name="value" rows="2" maxlength="3000" aria-label="{{ $key }}" class="field">{{ $value }}</textarea>
                        <button class="btn-small">{{ __('ui.admin_save') }}</button>
                    </form>
                @endforeach
            </div>
        </div>

        <div class="panel mt-4">
            <h2 class="panel-head">{{ __('ui.admin_changed_texts') }}</h2>
            <ul class="divide-y divide-slate-200">
                @forelse ($overrides as $override)
                    <li class="flex flex-wrap items-center justify-between gap-3 px-5 py-3 text-sm text-slate-700">
                        <span class="break-all">{{ $override->key }}: {{ $override->value }}</span>
                        <form method="POST" action="{{ route('admin.translations.update') }}">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="locale" value="{{ $locale }}">
                            <input type="hidden" name="key" value="{{ $override->key }}">
                            <button class="btn-small">{{ __('ui.forum_restore') }}</button>
                        </form>
                    </li>
                @empty
                    <li class="px-5 py-3 text-sm text-slate-500">{{ __('ui.admin_empty') }}</li>
                @endforelse
            </ul>
        </div>
    </section>
@endsection
