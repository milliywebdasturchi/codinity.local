@extends('layouts.app')

@section('title', $user->name)

@section('content')
    <section class="page">
        @include('admin.partials.heading', ['title' => $user->name])
        <div class="max-w-3xl">

        <form method="POST" action="{{ route('admin.users.update', $user) }}" class="panel mt-4 space-y-4 p-5">
            @csrf
            @method('PUT')
            @include('auth.partials.form-errors')
            @foreach (['name' => __('ui.admin_name'), 'username' => 'Username', 'email' => 'E-mail'] as $field => $label)
                <label class="block text-sm font-medium text-slate-700">{{ $label }}
                    <input type="{{ $field === 'email' ? 'email' : 'text' }}" name="{{ $field }}" value="{{ old($field, $user->$field) }}" class="field mt-2">
                </label>
            @endforeach
            <fieldset class="space-y-3">
                <legend class="text-sm font-medium text-slate-700">{{ __('ui.admin_roles') }}</legend>
                @foreach ($roles as $role)
                    <label class="flex items-center gap-3 text-sm text-slate-700">
                        <input type="checkbox" name="role_ids[]" value="{{ $role->id }}" @checked($user->roles->contains($role))>
                        {{ $role->name }}
                    </label>
                @endforeach
            </fieldset>
            <button type="submit" class="btn-primary">{{ __('ui.admin_save') }}</button>
        </form>

        <div class="panel mt-4 p-5">
            <h2 class="font-semibold text-slate-800">{{ __('ui.plans_subscription') }}</h2>
            <p class="mt-2 text-sm text-slate-500">
                @if ($subscription)
                    {{ $subscription->plan->localizedName() }} · {{ $subscription->ends_at ? __('ui.plans_until', ['date' => $subscription->ends_at->format('d.m.Y')]) : __('ui.plans_unlimited_term') }}
                @else
                    {{ __('ui.plans_no_subscription') }}
                @endif
            </p>
            @if ($plans->isNotEmpty())
                <form method="POST" action="{{ route('admin.subscriptions.grant', $user) }}" class="mt-4 grid gap-3 md:grid-cols-2">
                    @csrf
                    <select name="plan_id" aria-label="{{ __('ui.plans_title') }}" class="field">
                        @foreach ($plans as $plan)
                            <option value="{{ $plan->id }}">{{ $plan->localizedName() }}</option>
                        @endforeach
                    </select>
                    <input type="date" name="ends_on" aria-label="{{ __('ui.plans_ends_on') }}" class="field">
                    <button class="btn-primary">{{ __('ui.plans_grant') }}</button>
                </form>
            @else
                <p class="mt-3 text-sm text-slate-500">{{ __('ui.plans_activate_first') }}</p>
            @endif
            @if ($subscription)
                <form method="POST" action="{{ route('admin.subscriptions.cancel', $user) }}" class="mt-4" onsubmit="return confirm(@js(__('ui.admin_confirm')))">
                    @csrf
                    @method('DELETE')
                    <button class="btn-small">{{ __('ui.plans_cancel') }}</button>
                </form>
            @endif
        </div>

        @include('admin.partials.certificates')

        @unless ($user->is(auth()->user()))
            <form method="POST" action="{{ route('admin.users.toggle-block', $user) }}" class="mt-5" onsubmit="return confirm(@js(__('ui.admin_confirm')))">
                @csrf
                <button class="btn-small">{{ $user->blocked_at ? __('ui.admin_unblock') : __('ui.admin_block') }}</button>
            </form>
        @endunless
        </div>
    </section>
@endsection
