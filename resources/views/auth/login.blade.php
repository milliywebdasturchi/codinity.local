@extends('layouts.app')

@section('title', __('ui.login'))
@section('bare', '1')

@section('content')
    <x-auth-card>
        <h1 class="text-center text-xl font-semibold tracking-tight text-slate-900">{{ __('ui.login_title') }}</h1>
        <p class="mt-1.5 text-center text-sm text-slate-500">{{ __('ui.login_text') }}</p>
        <div class="mt-5 empty:hidden">@include('auth.partials.form-errors')</div>
        <form method="POST" action="{{ route('login') }}" class="mt-7 space-y-4">
            @csrf
            <div>
                <label for="email" class="label">{{ __('ui.email') }}</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email" autofocus class="form-input mt-1.5" />
            </div>
            <div>
                <div class="flex items-center justify-between gap-3">
                    <label for="password" class="label">{{ __('ui.password') }}</label>
                    <a href="{{ route('password.request') }}" class="text-xs text-slate-500 underline-offset-4 hover:text-slate-900 hover:underline">{{ __('ui.forgot_password') }}</a>
                </div>
                <div class="relative mt-1.5">
                    <input id="password" type="password" name="password" required autocomplete="current-password" class="form-input pr-10" />
                    <button type="button" data-toggle-password="password" class="absolute inset-y-0 right-0 flex w-10 items-center justify-center text-slate-500 hover:text-slate-900" aria-label="{{ __('ui.password') }}">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                    </button>
                </div>
            </div>
            <label class="flex items-center gap-2 text-sm text-slate-600">
                <input type="checkbox" name="remember" class="h-4 w-4 rounded border-slate-300 text-slate-900 focus:ring-slate-400"> {{ __('ui.remember_me') }}
            </label>
            <button class="btn-primary w-full" type="submit">{{ __('ui.login') }}</button>
        </form>
        <x-social-buttons />
        <p class="mt-6 text-center text-sm text-slate-500">{{ __('ui.no_account') }} <a href="{{ route('register') }}" class="font-medium text-slate-900 underline-offset-4 hover:underline">{{ __('ui.register') }}</a></p>
    </x-auth-card>
@endsection
