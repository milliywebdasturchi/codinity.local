@extends('layouts.app')

@section('title', __('ui.reset_password'))
@section('bare', '1')

@section('content')
    <x-auth-card>
            <h1 class="text-center text-xl font-semibold tracking-tight text-slate-900">{{ __('ui.reset_password') }}</h1>
            <div class="mt-5 empty:hidden">@include('auth.partials.form-errors')</div>
            <form method="POST" action="{{ route('password.update') }}" class="mt-7 space-y-4">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <label class="label">{{ __('ui.email') }}
                    <input type="email" name="email" value="{{ old('email', $email) }}" required autocomplete="email" class="form-input mt-1.5" />
                </label>
                <label class="label">{{ __('ui.password') }}
                    <input type="password" name="password" required autocomplete="new-password" minlength="8" class="form-input mt-1.5" />
                </label>
                <label class="label">{{ __('ui.password_confirmation') }}
                    <input type="password" name="password_confirmation" required autocomplete="new-password" minlength="8" class="form-input mt-1.5" />
                </label>
                <button class="btn-primary w-full" type="submit">{{ __('ui.reset_password') }}</button>
            </form>
    </x-auth-card>
@endsection
