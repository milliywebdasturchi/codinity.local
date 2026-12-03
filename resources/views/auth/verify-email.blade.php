@extends('layouts.app')

@section('title', __('ui.verify_email'))

@section('content')
    <section class="mx-auto max-w-lg px-5 py-14 sm:py-20">
        <div class="rounded-2xl border border-white/10 bg-slate-900/70 p-6 text-center shadow-2xl shadow-black/20 sm:p-9">
            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-blue-400/10 text-2xl text-blue-300">@</div>
            <h1 class="mt-5 text-2xl font-extrabold text-white">{{ __('ui.verify_email') }}</h1>
            <p class="mt-3 text-sm leading-6 text-slate-400">
                {{ config('mail.default') === 'log' ? __('ui.verification_email_logged') : __('ui.verify_text') }}
            </p>
            <form method="POST" action="{{ route('verification.send') }}" class="mt-6">
                @csrf
                <button class="rounded-xl bg-blue-500 px-5 py-3 font-bold text-white transition hover:bg-blue-400" type="submit">{{ __('ui.resend_verification') }}</button>
            </form>
            <form method="POST" action="{{ route('logout') }}" class="mt-4">
                @csrf
                <button class="text-sm text-slate-400 underline hover:text-white" type="submit">{{ __('ui.logout') }}</button>
            </form>
        </div>
    </section>
@endsection
