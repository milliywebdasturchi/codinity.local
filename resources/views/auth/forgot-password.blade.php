@extends('layouts.app')

@section('title', __('ui.forgot_password'))

@section('content')
    <section class="mx-auto max-w-lg px-5 py-14 sm:py-20">
        <div class="rounded-2xl border border-white/10 bg-slate-900/70 p-6 shadow-2xl shadow-black/20 sm:p-9">
            <h1 class="text-3xl font-extrabold text-white">{{ __('ui.forgot_title') }}</h1>
            <p class="mt-3 text-sm leading-6 text-slate-400">{{ __('ui.forgot_text') }}</p>
            @include('auth.partials.form-errors')
            <form method="POST" action="{{ route('password.email') }}" class="mt-6 space-y-5">
                @csrf
                <label class="block text-sm font-medium text-slate-300">{{ __('ui.email') }}
                    <input type="email" name="email" value="{{ old('email') }}" required autocomplete="email" class="form-input mt-2" />
                </label>
                <button class="w-full rounded-xl bg-blue-500 px-5 py-3.5 font-bold text-white transition hover:bg-blue-400" type="submit">{{ __('ui.send_reset_link') }}</button>
            </form>
        </div>
    </section>
@endsection
