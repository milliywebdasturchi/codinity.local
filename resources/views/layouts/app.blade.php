<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#080d2b">
    <title>@yield('title', __('ui.brand')) · {{ __('ui.slogan') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-codinity-navy text-slate-100 antialiased">
    <header class="relative z-10 border-b border-white/10 bg-codinity-navy/85 backdrop-blur">
        <nav class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-y-3 px-5 py-4 lg:px-8" aria-label="{{ __('ui.main_navigation') }}">
            <a href="{{ route('home') }}" class="flex items-center gap-2 text-xl font-extrabold tracking-tight text-white">
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-gradient-to-br from-blue-400 to-violet-500 text-sm font-black text-white">&lt;/&gt;</span>
                Codinity<span class="text-blue-400">.</span>
            </a>
            <div class="hidden items-center gap-6 text-sm font-medium text-slate-300 lg:flex">
                <a href="{{ route('challenges.index') }}" class="transition hover:text-white">{{ __('ui.nav_challenges') }}</a>
                <a href="{{ route('projects.index') }}" class="transition hover:text-white">{{ __('ui.nav_projects') }}</a>
                <a href="{{ route('academy.index') }}" class="transition hover:text-white">{{ __('ui.nav_academy') }}</a>
                <a href="{{ route('interview.index') }}" class="transition hover:text-white">{{ __('ui.nav_interview') }}</a>
                <a href="{{ route('home') }}#features" class="transition hover:text-white">{{ __('ui.nav_features') }}</a>
                <a href="{{ route('home') }}#how-it-works" class="transition hover:text-white">{{ __('ui.nav_how') }}</a>
                @can('viewAny', \App\Models\Challenge::class)
                    <a href="{{ route('challenge-management.index') }}" class="transition hover:text-white">{{ __('ui.challenge_management') }}</a>
                @endcan
                @can('viewAny', \App\Models\Submission::class)
                    <a href="{{ route('submission-reviews.index') }}" class="transition hover:text-white">{{ __('ui.review_queue') }}</a>
                @endcan
            </div>
            <div class="flex w-full flex-wrap items-center justify-between gap-3 lg:w-auto lg:flex-nowrap">
                <a href="{{ route('challenges.index') }}" class="text-xs font-semibold text-slate-300 transition hover:text-white lg:hidden">{{ __('ui.nav_challenges') }}</a>
                <a href="{{ route('projects.index') }}" class="text-xs font-semibold text-slate-300 transition hover:text-white lg:hidden">{{ __('ui.nav_projects') }}</a>
                <a href="{{ route('academy.index') }}" class="text-xs font-semibold text-slate-300 transition hover:text-white lg:hidden">{{ __('ui.nav_academy') }}</a>
                <a href="{{ route('interview.index') }}" class="text-xs font-semibold text-slate-300 transition hover:text-white lg:hidden">{{ __('ui.nav_interview') }}</a>
                @auth
                    <a href="{{ route('bookmarks.index') }}" class="text-xs font-semibold text-slate-300 transition hover:text-white">{{ __('ui.saved_items') }}</a>
                @endauth
                <form action="{{ route('locale.update', app()->getLocale() === 'uz' ? 'ru' : 'uz') }}" method="POST">
                    @csrf
                    <button class="rounded-lg border border-white/10 px-3 py-2 text-xs font-bold uppercase text-slate-300 transition hover:border-blue-400/50 hover:text-white" type="submit">
                        {{ app()->getLocale() === 'uz' ? 'RU' : 'UZ' }}
                    </button>
                </form>
                @auth
                    @php($unreadNotificationCount = auth()->user()->unreadNotifications()->count())
                    <a href="{{ route('notifications.index') }}" class="relative text-xs font-semibold text-slate-300 transition hover:text-white">
                        {{ __('ui.notifications_title') }}
                        @if ($unreadNotificationCount > 0)
                            <span class="ml-1 rounded-full bg-blue-500 px-2 py-0.5 text-[10px] font-bold text-white">{{ $unreadNotificationCount }}</span>
                        @endif
                    </a>
                    @can('viewAny', \App\Models\Challenge::class)
                        <a href="{{ route('challenge-management.index') }}" class="text-xs font-semibold text-slate-300 transition hover:text-white lg:hidden">{{ __('ui.challenge_management') }}</a>
                    @endcan
                    @can('viewAny', \App\Models\Submission::class)
                        <a href="{{ route('submission-reviews.index') }}" class="text-xs font-semibold text-slate-300 transition hover:text-white lg:hidden">{{ __('ui.review_queue') }}</a>
                    @endcan
                    <a href="{{ route('dashboard') }}" class="hidden rounded-lg px-4 py-2 text-sm font-semibold text-slate-200 transition hover:bg-white/5 sm:inline-flex">{{ __('ui.dashboard') }}</a>
                @else
                    <a href="{{ route('login') }}" class="hidden rounded-lg px-4 py-2 text-sm font-semibold text-slate-200 transition hover:bg-white/5 sm:inline-flex">{{ __('ui.login') }}</a>
                    <a href="{{ route('register') }}" class="rounded-lg bg-blue-500 px-4 py-2 text-sm font-bold text-white shadow-lg shadow-blue-500/20 transition hover:bg-blue-400">{{ __('ui.join') }}</a>
                @endauth
            </div>
        </nav>
    </header>

    @if (session('status'))
        <div class="mx-auto mt-5 max-w-3xl rounded-xl border border-emerald-400/20 bg-emerald-400/10 px-4 py-3 text-sm text-emerald-200" role="status">
            {{ session('status') }}
        </div>
    @endif

    <main>
        @yield('content')
    </main>

    <footer class="border-t border-white/10">
        <div class="mx-auto flex max-w-7xl flex-col gap-3 px-5 py-8 text-sm text-slate-500 sm:flex-row sm:items-center sm:justify-between lg:px-8">
            <span>© {{ date('Y') }} Codinity. {{ __('ui.footer_rights') }}</span>
            <span class="font-medium text-slate-400">{{ __('ui.slogan') }}</span>
        </div>
    </footer>
</body>
</html>
