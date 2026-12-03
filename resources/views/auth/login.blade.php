@extends('layouts.app')

@section('title', __('ui.login'))

@section('content')
    <section class="mx-auto max-w-lg px-5 py-14 sm:py-20">
        <div class="rounded-2xl border border-white/10 bg-slate-900/70 p-6 shadow-2xl shadow-black/20 sm:p-9">
            <span class="text-sm font-bold uppercase tracking-[.18em] text-blue-300">{{ __('ui.welcome_back') }}</span>
            <h1 class="mt-3 text-3xl font-extrabold text-white">{{ __('ui.login_title') }}</h1>
            <p class="mt-2 text-sm text-slate-400">{{ __('ui.login_text') }}</p>
            @include('auth.partials.form-errors')
            <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-5">
                @csrf
                <label class="block text-sm font-medium text-slate-300">{{ __('ui.email') }}
                    <input type="email" name="email" value="{{ old('email') }}" required autocomplete="email" autofocus class="form-input mt-2" />
                </label>
                <label class="block text-sm font-medium text-slate-300">{{ __('ui.password') }}
                    <input type="password" name="password" required autocomplete="current-password" class="form-input mt-2" />
                </label>
                <div class="flex items-center justify-between gap-3 text-sm">
                    <label class="flex items-center gap-2 text-slate-400"><input type="checkbox" name="remember" class="rounded border-white/20 bg-slate-950 text-blue-500 focus:ring-blue-500"> {{ __('ui.remember_me') }}</label>
                    <a href="{{ route('password.request') }}" class="font-medium text-blue-300 hover:text-blue-200">{{ __('ui.forgot_password') }}</a>
                </div>
                <button class="w-full rounded-xl bg-blue-500 px-5 py-3.5 font-bold text-white transition hover:bg-blue-400" type="submit">{{ __('ui.login') }}</button>
            </form>
            <p class="mt-6 text-center text-sm text-slate-400">{{ __('ui.no_account') }} <a href="{{ route('register') }}" class="font-semibold text-blue-300 hover:text-blue-200">{{ __('ui.register') }}</a></p>
        </div>
    </section>
@endsection
