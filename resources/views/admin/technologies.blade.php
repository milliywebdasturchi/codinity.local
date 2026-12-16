@extends('layouts.app')

@section('title', __('ui.technologies'))

@section('content')
    <section class="page">
        @include('admin.partials.heading', ['title' => __('ui.technologies')])
        <div class="mt-4">@include('auth.partials.form-errors')</div>

        <div class="panel mt-4 p-5">
            <h2 class="font-semibold text-slate-800">{{ __('ui.technology_new') }}</h2>
            <form method="POST" action="{{ route('admin.technologies.store') }}" class="mt-4 grid gap-3 md:grid-cols-[1fr_14rem_auto]">
                @csrf
                <input name="name" required maxlength="100" placeholder="{{ __('ui.admin_name') }}" aria-label="{{ __('ui.admin_name') }}" class="field">
                <select name="category" aria-label="{{ __('ui.category') }}" class="field">
                    @foreach (\App\Models\Technology::CATEGORIES as $category)
                        <option value="{{ $category }}">{{ __('ui.tech_category_'.$category) }}</option>
                    @endforeach
                </select>
                <button class="btn-primary">{{ __('ui.admin_add') }}</button>
            </form>
        </div>

        <div class="panel mt-4 divide-y divide-slate-200">
            @forelse ($technologies as $technology)
                <div class="flex flex-wrap items-center gap-3 px-5 py-3">
                    <form method="POST" action="{{ route('admin.technologies.update', $technology->id) }}" class="grid flex-1 gap-3 md:grid-cols-[1fr_14rem_auto]">
                        @csrf
                        @method('PUT')
                        <input name="name" value="{{ $technology->name }}" required maxlength="100" aria-label="{{ __('ui.admin_name') }}" class="field">
                        <select name="category" aria-label="{{ __('ui.category') }}" class="field">
                            @foreach (\App\Models\Technology::CATEGORIES as $category)
                                <option value="{{ $category }}" @selected($technology->category === $category)>{{ __('ui.tech_category_'.$category) }}</option>
                            @endforeach
                        </select>
                        <button class="btn-small">{{ __('ui.admin_save') }}</button>
                    </form>
                    @php($usage = ['users' => $technology->users_count, 'challenges' => $technology->challenges_count, 'projects' => $technology->projects_count])
                    <form method="POST" action="{{ route('admin.technologies.destroy', $technology->id) }}" onsubmit="return confirm(@js(__('ui.technology_delete_confirm', $usage + ['name' => $technology->name])))">
                        @csrf
                        @method('DELETE')
                        <button class="btn-small text-red-700">{{ __('ui.forum_delete') }}</button>
                    </form>
                </div>
            @empty
                <p class="px-5 py-4 text-sm text-slate-500">{{ __('ui.admin_empty') }}</p>
            @endforelse
        </div>
    </section>
@endsection
