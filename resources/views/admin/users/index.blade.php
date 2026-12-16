@extends('layouts.app')

@section('title', __('ui.admin_users'))

@section('content')
    <section class="page">
        @include('admin.partials.heading', ['title' => __('ui.admin_users')])
        <div class="panel mt-4">
            <form method="GET" action="{{ route('admin.users.index') }}" class="flex flex-wrap gap-3 p-4">
                <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="100" aria-label="{{ __('ui.search') }}" placeholder="{{ __('ui.search') }}" class="field sm:w-64">
                <select name="role" aria-label="{{ __('ui.admin_role') }}" class="field sm:w-52">
                    <option value="">{{ __('ui.admin_role') }}: {{ __('ui.admin_all') }}</option>
                    @foreach ($roles as $role)
                        <option value="{{ $role->slug }}" @selected(($filters['role'] ?? '') === $role->slug)>{{ $role->name }}</option>
                    @endforeach
                </select>
                <select name="state" aria-label="{{ __('ui.admin_state') }}" class="field sm:w-52">
                    <option value="">{{ __('ui.admin_state') }}: {{ __('ui.admin_all') }}</option>
                    @foreach (['active', 'blocked'] as $state)
                        <option value="{{ $state }}" @selected(($filters['state'] ?? '') === $state)>{{ __('ui.admin_state_'.$state) }}</option>
                    @endforeach
                </select>
                <button type="submit" class="btn-primary">{{ __('ui.apply_filters') }}</button>
            </form>
            @include('admin.partials.user-table', ['accounts' => $users])
            @if ($users->hasPages())
                <div class="border-t border-slate-200 p-4">{{ $users->links() }}</div>
            @endif
        </div>
    </section>
@endsection
