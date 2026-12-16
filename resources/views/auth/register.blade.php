@extends('layouts.app')

@section('title', __('ui.register'))
@section('bare', '1')

@section('content')
    <x-auth-card>
        <h1 class="text-center text-xl font-semibold tracking-tight text-slate-900">{{ __('ui.register_title') }}</h1>
        <p class="mt-1.5 text-center text-sm text-slate-500">{{ __('ui.register_text') }}</p>
        <div class="mt-5 empty:hidden">@include('auth.partials.form-errors')</div>
        <form method="POST" action="{{ route('register') }}" class="mt-7 space-y-4">
            @csrf
            <div class="grid gap-4 sm:grid-cols-2">
                @foreach (['first_name' => __('ui.first_name'), 'last_name' => __('ui.last_name')] as $field => $label)
                    <div>
                        <label for="{{ $field }}" class="label">{{ $label }}</label>
                        <input id="{{ $field }}" name="{{ $field }}" value="{{ old($field) }}" required autocomplete="{{ $field }}" class="form-input mt-1.5" />
                    </div>
                @endforeach
            </div>
            <div>
                <label for="username" class="label">{{ __('ui.username') }}</label>
                <input id="username" name="username" value="{{ old('username') }}" required autocomplete="username" minlength="3" maxlength="30" class="form-input mt-1.5" />
            </div>
            <div>
                <label for="email" class="label">{{ __('ui.email') }}</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email" class="form-input mt-1.5" />
            </div>
            <div>
                <label for="password" class="label">{{ __('ui.password') }}</label>
                <div class="relative mt-1.5">
                    <input id="password" type="password" name="password" required autocomplete="new-password" minlength="8" class="form-input pr-10" />
                    <button type="button" data-toggle-password="password" class="absolute inset-y-0 right-0 flex w-10 items-center justify-center text-slate-500 hover:text-slate-900" aria-label="{{ __('ui.password') }}">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                    </button>
                </div>
            </div>
            <div>
                <label for="password_confirmation" class="label">{{ __('ui.password_confirmation') }}</label>
                <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" minlength="8" class="form-input mt-1.5" />
            </div>
            <button class="btn-primary w-full" type="submit">{{ __('ui.register') }}</button>
        </form>
        <x-social-buttons />
        <p class="mt-6 text-center text-sm text-slate-500">{{ __('ui.have_account') }} <a href="{{ route('login') }}" class="font-medium text-slate-900 underline-offset-4 hover:underline">{{ __('ui.login') }}</a></p>
    </x-auth-card>
@endsection
