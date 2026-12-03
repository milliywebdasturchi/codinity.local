@extends('layouts.app')

@section('title', __('ui.reset_password'))

@section('content')
    <section class="mx-auto max-w-lg px-5 py-14 sm:py-20">
        <div class="rounded-2xl border border-white/10 bg-slate-900/70 p-6 shadow-2xl shadow-black/20 sm:p-9">
            <h1 class="text-3xl font-extrabold text-white">{{ __('ui.reset_password') }}</h1>
            @include('auth.partials.form-errors')
            <form method="POST" action="{{ route('password.update') }}" class="mt-6 space-y-5">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <label class="block text-sm font-medium text-slate-300">{{ __('ui.email') }}
                    <input type="email" name="email" value="{{ old('email', $email) }}" required autocomplete="email" class="form-input mt-2" />
                </label>
                <label class="block text-sm font-medium text-slate-300">{{ __('ui.password') }}
                    <input type="password" name="password" required autocomplete="new-password" minlength="8" class="form-input mt-2" />
                </label>
                <label class="block text-sm font-medium text-slate-300">{{ __('ui.password_confirmation') }}
                    <input type="password" name="password_confirmation" required autocomplete="new-password" minlength="8" class="form-input mt-2" />
                </label>
                <button class="w-full rounded-xl bg-blue-500 px-5 py-3.5 font-bold text-white transition hover:bg-blue-400" type="submit">{{ __('ui.reset_password') }}</button>
            </form>
        </div>
    </section>
@endsection
