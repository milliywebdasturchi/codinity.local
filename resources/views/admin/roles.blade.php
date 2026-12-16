@extends('layouts.app')

@section('title', __('ui.admin_permissions'))

@section('content')
    <section class="page">
        @include('admin.partials.heading', ['title' => __('ui.admin_permissions')])
        <p class="mt-2 text-sm text-slate-500">{{ __('ui.admin_permissions_help') }}</p>
        <div class="mt-4 grid items-start gap-4 md:grid-cols-2 2xl:grid-cols-3">
            @foreach ($roles as $role)
                <form method="POST" action="{{ route('admin.roles.update', $role) }}" class="panel">
                    @csrf
                    @method('PUT')
                    <h2 class="panel-head">{{ $role->name }}</h2>
                    <div class="space-y-3 p-5">
                        @foreach ($permissions as $permission)
                            <label class="flex items-center gap-3 text-sm text-slate-700">
                                <input type="checkbox" name="permissions[]" value="{{ $permission }}" @checked(in_array($permission, $role->effectivePermissions(), true))>
                                {{ __('ui.permission_'.str_replace('.', '_', $permission)) }}
                            </label>
                        @endforeach
                    </div>
                    <div class="panel-foot"><button class="btn-primary">{{ __('ui.admin_save') }}</button></div>
                </form>
            @endforeach
        </div>
    </section>
@endsection
