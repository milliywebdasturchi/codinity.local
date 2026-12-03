@extends('layouts.app')

@section('title', __('ui.dashboard'))

@section('content')
    @php($user = Auth::user())
    <section class="mx-auto max-w-7xl px-5 py-14 lg:px-8">
        <span class="text-sm font-bold uppercase tracking-[.18em] text-blue-300">{{ __('ui.member_area') }}</span>
        <h1 class="mt-3 text-3xl font-extrabold text-white">{{ __('ui.dashboard_greeting', ['name' => $user->first_name ?: $user->name]) }}</h1>
        <p class="mt-3 max-w-2xl text-slate-400">{{ __('ui.dashboard_intro') }}</p>
        <div class="mt-8 flex flex-col gap-5 rounded-2xl border border-white/10 bg-slate-900/70 p-6 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-slate-500">{{ __('ui.developer_profile') }}</p>
                <p class="mt-2 text-lg font-bold text-white">{{ $user->username ? '@'.$user->username : __('ui.profile_not_set') }}</p>
                <p class="mt-1 text-sm text-slate-400">{{ ($user->profile?->is_public ?? true) ? __('ui.public_profile') : __('ui.private_profile') }}</p>
            </div>
            <div class="flex flex-col gap-3 sm:flex-row">
                <a href="{{ route('profile.edit') }}" class="rounded-xl bg-codinity-blue px-4 py-2.5 text-center text-sm font-bold text-white transition hover:brightness-110">{{ __('ui.edit_profile') }}</a>
                @can('viewAny', \App\Models\Challenge::class)
                    <a href="{{ route('challenge-management.index') }}" class="rounded-xl border border-white/10 px-4 py-2.5 text-center text-sm font-semibold text-slate-200 transition hover:bg-white/5">{{ __('ui.challenge_management') }}</a>
                @endcan
                @can('viewAny', \App\Models\Submission::class)
                    <a href="{{ route('submission-reviews.index') }}" class="rounded-xl border border-white/10 px-4 py-2.5 text-center text-sm font-semibold text-slate-200 transition hover:bg-white/5">{{ __('ui.review_queue') }}</a>
                @endcan
                @if ($user->username)
                    <a href="{{ route('profiles.show', $user->username) }}" class="rounded-xl border border-white/10 px-4 py-2.5 text-center text-sm font-semibold text-slate-200 transition hover:bg-white/5">{{ __('ui.view_profile') }}</a>
                @endif
            </div>
        </div>
        <div class="mt-9 grid gap-5 md:grid-cols-3">
            @foreach ([
                ['title' => __('ui.feature_challenges'), 'text' => __('ui.dashboard_challenges'), 'icon' => '</>'],
                ['title' => __('ui.feature_projects'), 'text' => __('ui.dashboard_projects'), 'icon' => '⌘'],
                ['title' => __('ui.feature_learning'), 'text' => __('ui.dashboard_learning'), 'icon' => '↗'],
            ] as $card)
                <article class="rounded-2xl border border-white/10 bg-slate-900/70 p-6">
                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-blue-400/10 font-mono font-bold text-blue-300">{{ $card['icon'] }}</div>
                    <h2 class="mt-5 text-lg font-bold text-white">{{ $card['title'] }}</h2>
                    <p class="mt-2 text-sm leading-6 text-slate-400">{{ $card['text'] }}</p>
                </article>
            @endforeach
        </div>
        <form method="POST" action="{{ route('logout') }}" class="mt-8">
            @csrf
            <button type="submit" class="rounded-lg border border-white/10 px-4 py-2 text-sm font-semibold text-slate-300 transition hover:bg-white/5">{{ __('ui.logout') }}</button>
        </form>
    </section>
@endsection
