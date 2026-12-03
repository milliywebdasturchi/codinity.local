@extends('layouts.app')

@section('title', __('ui.register'))

@section('content')
    <section class="mx-auto max-w-xl px-5 py-14 sm:py-20">
        <div class="rounded-2xl border border-white/10 bg-slate-900/70 p-6 shadow-2xl shadow-black/20 sm:p-9">
            <div class="mb-8">
                <span class="text-sm font-bold uppercase tracking-[.18em] text-blue-300">{{ __('ui.join') }}</span>
                <h1 class="mt-3 text-3xl font-extrabold text-white">{{ __('ui.register_title') }}</h1>
                <p class="mt-2 text-sm text-slate-400">{{ __('ui.register_text') }}</p>
            </div>
            @include('auth.partials.form-errors')
            <form method="POST" action="{{ route('register') }}" class="mt-6 space-y-5">
                @csrf
                <div class="grid gap-5 sm:grid-cols-2">
                    @foreach (['first_name' => __('ui.first_name'), 'last_name' => __('ui.last_name')] as $field => $label)
                        <label class="block text-sm font-medium text-slate-300">
                            {{ $label }}
                            <input name="{{ $field }}" value="{{ old($field) }}" required autocomplete="{{ $field }}" class="form-input mt-2" />
                        </label>
                    @endforeach
                </div>
                <label class="block text-sm font-medium text-slate-300">{{ __('ui.username') }}
                    <input name="username" value="{{ old('username') }}" required autocomplete="username" minlength="3" maxlength="30" class="form-input mt-2" />
                </label>
                <label class="block text-sm font-medium text-slate-300">{{ __('ui.email') }}
                    <input type="email" name="email" value="{{ old('email') }}" required autocomplete="email" class="form-input mt-2" />
                </label>
                <div class="grid gap-5 sm:grid-cols-2">
                    <label class="block text-sm font-medium text-slate-300">{{ __('ui.password') }}
                        <input type="password" name="password" required autocomplete="new-password" minlength="8" class="form-input mt-2" />
                    </label>
                    <label class="block text-sm font-medium text-slate-300">{{ __('ui.password_confirmation') }}
                        <input type="password" name="password_confirmation" required autocomplete="new-password" minlength="8" class="form-input mt-2" />
                    </label>
                </div>
                <button class="w-full rounded-xl bg-blue-500 px-5 py-3.5 font-bold text-white transition hover:bg-blue-400" type="submit">{{ __('ui.register') }}</button>
            </form>
            <p class="mt-6 text-center text-sm text-slate-400">{{ __('ui.have_account') }} <a href="{{ route('login') }}" class="font-semibold text-blue-300 hover:text-blue-200">{{ __('ui.login') }}</a></p>
        </div>
    </section>
@endsection
