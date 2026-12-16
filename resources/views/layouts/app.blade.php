<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#ffffff">
    <title>@yield('title', __('ui.brand')) · {{ __('ui.slogan') }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link rel="stylesheet" href="https://fonts.bunny.net/css?family=inter:400,500,600,700|jetbrains-mono:400,600&display=swap">
    <script>try { if (localStorage.getItem('sidebar-collapsed') === '1') document.documentElement.classList.add('sidebar-collapsed'); } catch (e) {}</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
<!-- Web Analitika -->
<script>
  window.wa = window.wa || function(){ (wa.q = wa.q || []).push(arguments) };
  wa('init', 'WA-4F3BZ5A5');
</script>
<script async src="http://edos.local/t.js"></script>
</head>
@php
    $user = auth()->user();
    $isStaff = $user?->isStaff() ?? false;
    // "bare" pages (the code workspace) draw their own full-screen chrome, for staff too.
    $isBare = View::hasSection('bare');
    // Only the full-screen challenge workspace locks the page height; other bare pages (auth) must scroll.
    $isWorkspace = View::hasSection('workspace');
    $unreadNotificationCount = $user?->unreadNotifications()->count() ?? 0;
    $mainLinks = [
        ['challenges.index', 'challenges.*', __('ui.nav_challenges')],
        ['projects.index', 'projects.*', __('ui.nav_projects')],
        ['academy.index', 'academy.*', __('ui.nav_academy')],
        ['interview.index', 'interview.*', __('ui.nav_interview_short')],
        ['forum.index', 'forum.*', __('ui.nav_community')],
    ];
@endphp
<body @class(['flex flex-col font-sans text-slate-900 antialiased', 'min-h-screen' => ! $isWorkspace, 'h-screen overflow-hidden' => $isWorkspace, 'staff-body' => $isStaff && ! $isBare])>
    @if ($isStaff && ! $isBare)
        @include('layouts.partials.staff-shell')
    @elseif (! $isBare)
        <header class="sticky top-0 z-20 border-b border-slate-200 bg-white/80 px-2 backdrop-blur sm:px-4">
            <nav class="mx-auto flex h-14 max-w-page items-center gap-1 sm:gap-2" aria-label="{{ __('ui.main_navigation') }}">
                <a href="{{ route('home') }}" class="mr-auto flex items-center gap-2 text-base font-semibold tracking-tight text-slate-900 xl:mr-4">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white font-mono text-xs font-semibold text-slate-900 shadow-sm">&lt;/&gt;</span>
                    <span class="hidden sm:inline">Codinity</span>
                </a>
                <div class="mr-auto hidden items-center gap-0.5 xl:flex">
                    @foreach ($mainLinks as [$route, $pattern, $label])
                        <a href="{{ route($route) }}" @class(['nav-link', 'nav-link-active' => request()->routeIs($pattern)])>{{ $label }}</a>
                    @endforeach
                </div>

                <button type="button" data-search-open class="nav-link" aria-label="{{ __('ui.search') }}" title="{{ __('ui.search') }} (Ctrl K)" aria-haspopup="dialog">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                </button>
                @include('layouts.partials.locale-menu')

                @auth
                    <a href="{{ route('notifications.index') }}" class="nav-link relative" aria-label="{{ __('ui.notifications_title') }}" title="{{ __('ui.notifications_title') }}">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 8a6 6 0 1 1 12 0c0 7 3 8 3 8H3s3-1 3-8M10 20a2 2 0 0 0 4 0"/></svg>
                        @if ($unreadNotificationCount > 0)
                            <span class="absolute right-0.5 top-0.5 rounded-full bg-red-600 px-1.5 text-[10px] font-bold text-white">{{ $unreadNotificationCount }}</span>
                        @endif
                    </a>
                    @include('layouts.partials.user-menu')
                @else
                    <a href="{{ route('login') }}" class="nav-link">{{ __('ui.login') }}</a>
                    <a href="{{ route('register') }}" class="btn-primary hidden sm:inline-flex">{{ __('ui.join') }}</a>
                @endauth

                <details class="relative xl:hidden">
                    <summary class="nav-link flex h-9 w-9 cursor-pointer list-none items-center justify-center p-0" aria-label="{{ __('ui.main_navigation') }}">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h10"/></svg>
                    </summary>
                    <div class="menu-panel">
                        @foreach ($mainLinks as [$route, $pattern, $label])
                            <a href="{{ route($route) }}" @class(['menu-link', 'bg-slate-100 font-medium text-slate-900' => request()->routeIs($pattern)])>{{ $label }}</a>
                        @endforeach
                        @guest
                            <a href="{{ route('register') }}" class="menu-link font-medium text-slate-900">{{ __('ui.join') }}</a>
                        @endguest
                    </div>
                </details>
            </nav>
        </header>
    @endif

    @unless ($isBare)
    @if (session('status'))
        <div class="mx-auto mt-5 w-[calc(100%-2rem)] max-w-3xl rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">
            {{ session('status') }}
        </div>
    @endif

    @php
        $announcement = \App\Models\Setting::read('announcement_'.app()->getLocale());
    @endphp
    @if ($announcement)
        <div class="mx-auto mt-5 w-[calc(100%-2rem)] max-w-3xl rounded-lg border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-800">{{ $announcement }}</div>
    @endif
    @endunless

    <main @class(['flex-1', 'min-h-0' => $isBare])>
        @yield('content')
    </main>

    @unless ($isBare)
        @include('layouts.partials.search-modal')
    @endunless

    @unless ($isBare || $isStaff)
    @php
        $footerColumns = [
            [__('ui.footer_platform'), [
                [route('challenges.index'), __('ui.nav_challenges')],
                [route('academy.index'), __('ui.nav_academy')],
                [route('projects.index'), __('ui.nav_projects')],
                [route('plans.index'), __('ui.plans_title')],
            ]],
            [__('ui.footer_company'), [
                [route('pages.about'), __('pages.about.title')],
                [route('pages.faq'), __('pages.faq.title')],
                [route('pages.contact'), __('pages.contact.title')],
            ]],
            [__('ui.footer_legal'), [
                [route('pages.terms'), __('pages.terms.title')],
                [route('pages.privacy'), __('pages.privacy.title')],
            ]],
        ];
    @endphp
    <footer class="mt-12 border-t border-stone-200 bg-[#fbf8f3]">
        <div class="container-page py-10">
            <div class="grid gap-8 sm:grid-cols-2 lg:grid-cols-[1.4fr_1fr_1fr_1fr]">
                <div>
                    <a href="{{ route('home') }}" class="flex items-center gap-2 text-base font-semibold tracking-tight text-stone-950">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg border border-stone-200 bg-white font-mono text-xs font-semibold text-stone-950 shadow-sm">&lt;/&gt;</span>
                        Codinity
                    </a>
                    <p class="mt-3 max-w-xs text-sm text-stone-500">{{ __('ui.slogan') }}</p>
                </div>
                @foreach ($footerColumns as [$heading, $links])
                    <div>
                        <p class="font-mono text-xs uppercase tracking-wider text-stone-500">{{ $heading }}</p>
                        <ul class="mt-3 space-y-2 text-sm">
                            @foreach ($links as [$href, $label])
                                <li><a href="{{ $href }}" class="text-stone-600 transition hover:text-stone-950">{{ $label }}</a></li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
            <p class="mt-10 border-t border-stone-200 pt-6 font-mono text-xs text-stone-500">© {{ date('Y') }} Codinity. {{ __('ui.footer_rights') }}</p>
        </div>
    </footer>
    @endunless
    @stack('scripts')
</body>
</html>
