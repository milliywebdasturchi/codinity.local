@extends('layouts.app')

@section('title', __('ui.forgot_password'))
@section('bare', '1')

@section('content')
    <x-auth-card>
            <h1 class="text-center text-xl font-semibold tracking-tight text-slate-900">{{ __('ui.forgot_title') }}</h1>
            <p class="mt-1.5 text-center text-sm leading-6 text-slate-500">{{ __('ui.forgot_text') }}</p>
            <div class="mt-5 empty:hidden">@include('auth.partials.form-errors')</div>
            <form method="POST" action="{{ route('password.email') }}" class="mt-7 space-y-4">
                @csrf
                <label class="label">{{ __('ui.email') }}
                    <input type="email" name="email" value="{{ old('email') }}" required autocomplete="email" class="form-input mt-1.5" />
                </label>
                <button class="btn-primary w-full" type="submit">{{ __('ui.send_reset_link') }}</button>
            </form>
    </x-auth-card>
@endsection
