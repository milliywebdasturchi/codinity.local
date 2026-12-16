@extends('layouts.app')

@section('title', __('ui.verify_email'))
@section('bare', '1')

@section('content')
    <x-auth-card>
            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-lg border border-slate-200 bg-slate-50 font-mono text-xl text-slate-900">@</div>
            <h1 class="mt-5 text-center text-xl font-semibold tracking-tight text-slate-900">{{ __('ui.verify_email') }}</h1>
            <p class="mt-1.5 text-center text-sm leading-6 text-slate-500">
                {{ config('mail.default') === 'log' ? __('ui.verification_email_logged') : __('ui.verify_text') }}
            </p>
            <form method="POST" action="{{ route('verification.send') }}" class="mt-6">
                @csrf
                <button class="btn-primary w-full" type="submit">{{ __('ui.resend_verification') }}</button>
            </form>
            <form method="POST" action="{{ route('logout') }}" class="mt-4">
                @csrf
                <button class="w-full text-center text-sm text-slate-500 underline underline-offset-4 hover:text-slate-900" type="submit">{{ __('ui.logout') }}</button>
            </form>
    </x-auth-card>
@endsection
