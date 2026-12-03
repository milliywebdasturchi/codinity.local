@extends('layouts.app')

@section('title', __('ui.premium_challenge'))

@section('content')
    <section class="mx-auto max-w-3xl px-5 py-16">
        <div class="rounded-3xl border border-violet-400/20 bg-slate-900/70 p-8 text-center sm:p-12">
            <span class="inline-flex rounded-full border border-violet-400/25 bg-violet-400/10 px-3 py-1 text-xs font-bold uppercase tracking-wider text-violet-200">{{ __('ui.premium') }}</span>
            <h1 class="mt-5 text-3xl font-extrabold text-white">{{ __('ui.premium_challenge') }}</h1>
            <p class="mt-3 text-xl font-bold text-slate-200">{{ $challenge->title }}</p>
            <p class="mx-auto mt-3 max-w-xl text-sm leading-6 text-slate-400">{{ __('ui.premium_challenge_locked') }}</p>
            @guest
                <a href="{{ route('register') }}" class="mt-7 inline-flex rounded-xl bg-codinity-blue px-5 py-3 text-sm font-bold text-white transition hover:brightness-110">{{ __('ui.register') }}</a>
            @endguest
        </div>
    </section>
@endsection
