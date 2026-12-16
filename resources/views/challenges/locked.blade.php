@extends('layouts.app')

@section('title', __('ui.premium_challenge'))

@section('content')
    <section class="container-page py-12">
        <div class="mx-auto max-w-3xl rounded-2xl border border-stone-200 bg-[#fbf8f3] p-8 text-center sm:p-12">
            <span class="chip chip-peach font-mono">★ {{ __('ui.premium') }}</span>
            <h1 class="mt-5 text-3xl font-semibold text-stone-950">{{ __('ui.premium_challenge') }}</h1>
            <p class="mt-3 text-xl font-semibold text-stone-700">{{ $challenge->title }}</p>
            <p class="mx-auto mt-3 max-w-xl text-sm leading-6 text-stone-500">{{ __('ui.premium_challenge_locked') }}</p>
            @guest
                <a href="{{ route('register') }}" class="btn-primary mt-6">{{ __('ui.register') }}</a>
            @endguest
        </div>
    </section>
@endsection
