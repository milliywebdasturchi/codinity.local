@extends('layouts.app')

@section('title', __('ui.admin_categories'))

@section('content')
    <section class="page">
        @include('admin.partials.heading', ['title' => __('ui.admin_categories')])
        <div class="mt-4">@include('auth.partials.form-errors')</div>

        <div class="panel mt-4">
            <div class="flex flex-wrap gap-1 border-b border-slate-200 p-3">
                @foreach ($types as $item)
                    <a href="{{ route('admin.categories.index', $item) }}" @class(['nav-link', 'nav-link-active' => $item === $type])>{{ __('ui.admin_category_'.$item) }}</a>
                @endforeach
            </div>
            <div class="divide-y divide-slate-200">
                @foreach ($categories as $category)
                    <form method="POST" action="{{ route('admin.categories.update', [$type, $category->id]) }}" class="grid items-center gap-3 px-5 py-3 md:grid-cols-2 xl:grid-cols-[10rem_1fr_1fr_10rem_auto]">
                        @csrf
                        @method('PUT')
                        <span class="break-all text-sm text-slate-500">{{ $category->slug }}</span>
                        <input name="name_uz" value="{{ $category->name_uz }}" required maxlength="100" aria-label="UZ" class="field">
                        <input name="name_ru" value="{{ $category->name_ru }}" required maxlength="100" aria-label="RU" class="field">
                        <select name="is_active" aria-label="{{ __('ui.admin_state') }}" class="field">
                            <option value="1" @selected($category->is_active)>{{ __('ui.admin_state_active') }}</option>
                            <option value="0" @selected(! $category->is_active)>{{ __('ui.admin_state_inactive') }}</option>
                        </select>
                        <button class="btn-small">{{ __('ui.admin_save') }}</button>
                    </form>
                @endforeach
            </div>
        </div>

        <div class="panel mt-4 p-5">
            <h2 class="font-semibold text-slate-800">{{ __('ui.admin_new_category') }}</h2>
            <form method="POST" action="{{ route('admin.categories.store', $type) }}" class="mt-4 grid gap-3 md:grid-cols-2 xl:grid-cols-[1fr_1fr_1fr_auto]">
                @csrf
                <input name="slug" required maxlength="100" placeholder="slug" aria-label="slug" class="field">
                <input name="name_uz" required maxlength="100" placeholder="UZ" aria-label="UZ" class="field">
                <input name="name_ru" required maxlength="100" placeholder="RU" aria-label="RU" class="field">
                <button class="btn-primary">{{ __('ui.admin_add') }}</button>
            </form>
        </div>
    </section>
@endsection
