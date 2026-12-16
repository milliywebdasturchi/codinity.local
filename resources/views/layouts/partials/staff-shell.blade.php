@php
    $isAdministrator = $user->can('admin');
    $icons = [
        'home' => 'M3 11 12 3l9 8M5 10v10h14V10',
        'users' => 'M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM2 21a7 7 0 0 1 14 0M16 3a4 4 0 0 1 0 8M18 14a7 7 0 0 1 4 7',
        'shield' => 'M12 3 4 6v6c0 5 8 9 8 9s8-4 8-9V6Z',
        'code' => 'm8 8-4 4 4 4M16 8l4 4-4 4',
        'check' => 'M20 6 9 17l-5-5',
        'book' => 'M4 5a2 2 0 0 1 2-2h14v15H6a2 2 0 0 0-2 2Zm0 15a2 2 0 0 0 2 1h14',
        'chat' => 'M4 4h16v12H9l-5 4Z',
        'folder' => 'M3 6h6l2 2h10v11H3Z',
        'tag' => 'M3 3h8l10 10-8 8L3 11ZM7.5 7.5h.01',
        'flag' => 'M5 21V4h13l-2 4 2 4H5',
        'card' => 'M3 6h18v12H3ZM3 10h18',
        'chart' => 'M4 20V10M10 20V4M16 20v-7M22 20H2',
        'globe' => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18ZM3 12h18M12 3c3 3 3 15 0 18M12 3c-3 3-3 15 0 18',
        'gear' => 'M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6ZM12 2v3M12 19v3M2 12h3M19 12h3M5 5l2 2M17 17l2 2M19 5l-2 2M7 17l-2 2',
        'clock' => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18ZM12 7v5l3 2',
        'layers' => 'm12 3 9 5-9 5-9-5Zm-9 9 9 5 9-5M3 16l9 5 9-5',
    ];

    // Each link: [route, active pattern, icon, label, route parameters, visible].
    $groups = [
        '' => [
            ['admin.dashboard', 'admin.dashboard', 'home', __('ui.admin_overview'), [], $isAdministrator],
            ['moderation.dashboard', 'moderation.dashboard', 'home', __('ui.moderation_overview'), [], ! $isAdministrator],
            ['admin.users.index', 'admin.users.*', 'users', __('ui.admin_users'), [], $isAdministrator],
            ['admin.roles.index', 'admin.roles.*', 'shield', __('ui.admin_permissions'), [], $isAdministrator],
        ],
        __('ui.admin_group_content') => [
            ['challenge-management.index', 'challenge-management.*', 'code', __('ui.challenge_management'), [], $user->can('viewAny', \App\Models\Challenge::class)],
            ['academy-management.index', 'academy-management.*', 'book', __('ui.manage_academy_short'), [], $user->can('viewAny', \App\Models\LearningMaterial::class)],
            ['interview-management.index', 'interview-management.*', 'chat', __('ui.manage_interview_short'), [], $user->can('viewAny', \App\Models\LearningMaterial::class)],
            ['admin.categories.index', 'admin.categories.*', 'tag', __('ui.admin_categories'), ['challenge'], $isAdministrator],
            ['admin.technologies.index', 'admin.technologies.*', 'layers', __('ui.technologies'), [], $isAdministrator],
            ['admin.projects.index', 'admin.projects.*', 'folder', __('ui.admin_projects'), [], $isAdministrator],
            ['forum.reports', 'forum.reports', 'flag', __('ui.forum_reports'), [], $user->can('moderate', \App\Models\ForumTopic::class)],
        ],
        __('ui.admin_group_system') => [
            ['admin.plans.index', 'admin.plans.*', 'card', __('ui.plans_title'), [], $isAdministrator],
            ['admin.reports', 'admin.reports', 'chart', __('ui.admin_reports'), [], $isAdministrator],
            ['admin.translations.index', 'admin.translations.*', 'globe', __('ui.admin_translations'), [], $isAdministrator],
            ['admin.settings.edit', 'admin.settings.*', 'gear', __('ui.admin_settings'), [], $isAdministrator],
            ['admin.oauth.edit', 'admin.oauth.*', 'shield', __('ui.admin_oauth'), [], $isAdministrator],
            ['admin.judge.edit', 'admin.judge.*', 'code', __('ui.admin_judge'), [], $isAdministrator],
            ['admin.audit', 'admin.audit', 'clock', __('ui.admin_audit'), [], $isAdministrator],
        ],
        __('ui.admin_group_platform') => [
            ['challenges.index', 'challenges.*', 'code', __('ui.nav_challenges'), [], true],
            ['projects.index', 'projects.*', 'folder', __('ui.nav_projects'), [], true],
            ['academy.index', 'academy.*', 'book', __('ui.nav_academy'), [], true],
            ['interview.index', 'interview.*', 'chat', __('ui.nav_interview_short'), [], true],
            ['forum.index', ['forum.index', 'forum.show', 'forum.create'], 'users', __('ui.nav_community'), [], true],
        ],
    ];
    $groups = array_filter(array_map(fn ($links) => array_filter($links, fn ($link) => $link[5]), $groups));

    // Administrators get a solid dark badge, moderators a green one, so it is always clear which desk you are at.
    $accent = $isAdministrator
        ? ['chip' => 'bg-slate-900 text-slate-50', 'label' => __('ui.role_administrator')]
        : ['chip' => 'bg-emerald-50 text-emerald-700', 'label' => __('ui.role_moderator')];

    // One cheap count for the forum reports link; other links have no badge.
    $badges = [];
    if ($user->can('moderate', \App\Models\ForumTopic::class)) {
        $badges['forum.reports'] = \App\Models\Report::where('status', 'pending')->count();
    }

    $initial = mb_strtoupper(mb_substr($user->first_name ?: $user->name, 0, 1));
    $panelHome = $isAdministrator ? route('admin.dashboard') : route('moderation.dashboard');
    $pageTitle = trim(html_entity_decode(strip_tags(View::yieldContent('title')), ENT_QUOTES));
    $showPageTitle = $pageTitle !== '' && $pageTitle !== __('ui.admin_panel');
    $ico = 'h-4 w-4 shrink-0 text-slate-500';
    $svg = 'fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"';
@endphp

<input type="checkbox" id="sidebar-toggle" class="peer sr-only" aria-label="{{ __('ui.main_navigation') }}">
<label for="sidebar-toggle" class="fixed inset-0 z-30 hidden bg-slate-900/20 peer-checked:block lg:peer-checked:hidden" aria-hidden="true"></label>

<aside class="staff-aside invisible fixed inset-y-0 left-0 z-40 flex -translate-x-full flex-col border-r border-slate-200 bg-slate-50 transition-all peer-checked:visible peer-checked:translate-x-0 lg:visible lg:translate-x-0">
    <div class="flex h-14 items-center gap-2 px-3">
        <a href="{{ $user->homeRoute() }}" class="sb-center flex min-w-0 flex-1 items-center gap-2 rounded-md p-1 text-sm font-semibold text-slate-900 hover:bg-slate-200/60" title="Codinity">
            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-md bg-slate-900 font-mono text-[11px] font-semibold text-white">&lt;/&gt;</span>
            <span class="sb-hide truncate">Codinity</span>
        </a>
        <span class="sb-hide shrink-0 rounded-md px-2 py-0.5 text-xs font-medium {{ $accent['chip'] }}">{{ $accent['label'] }}</span>
    </div>

    <nav class="flex-1 overflow-y-auto px-2 pb-4" aria-label="{{ __('ui.admin_panel') }}">
        @foreach ($groups as $heading => $links)
            @php
                $linkList = collect($links)->map(fn ($link) => [...$link, request()->routeIs($link[1])]);
            @endphp
            @if ($heading === '')
                <ul class="space-y-0.5">
                    @foreach ($linkList as [$route, $pattern, $icon, $label, $parameters, , $active])
                        @include('layouts.partials.staff-link')
                    @endforeach
                </ul>
            @else
                <details class="sb-group group mt-3" data-group open>
                    <summary class="sb-hide flex cursor-pointer list-none items-center justify-between rounded-md px-2 py-1 text-xs text-slate-500 hover:text-slate-900 [&::-webkit-details-marker]:hidden">
                        {{ $heading }}
                        <svg class="h-3.5 w-3.5 transition group-open:rotate-90" viewBox="0 0 24 24" {!! $svg !!}><path d="m9 6 6 6-6 6"/></svg>
                    </summary>
                    <ul class="mt-0.5 space-y-0.5">
                        @foreach ($linkList as [$route, $pattern, $icon, $label, $parameters, , $active])
                            @include('layouts.partials.staff-link')
                        @endforeach
                    </ul>
                </details>
            @endif
        @endforeach
    </nav>

    <details class="relative p-2" data-dropdown>
        <summary class="sb-center flex cursor-pointer list-none items-center gap-2 rounded-lg border border-slate-200 bg-white p-1.5 shadow-sm hover:bg-slate-50 [&::-webkit-details-marker]:hidden" title="{{ $user->name }}">
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-md text-sm font-semibold {{ $accent['chip'] }}">{{ $initial }}</span>
            <span class="sb-hide min-w-0 flex-1 truncate text-sm font-medium text-slate-900">{{ $user->name }}</span>
            <svg class="sb-hide mr-1 h-4 w-4 shrink-0 text-slate-500" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="5" cy="12" r="1.6"/><circle cx="12" cy="12" r="1.6"/><circle cx="19" cy="12" r="1.6"/></svg>
        </summary>
        <div class="menu-panel bottom-full left-2 right-auto mb-1 w-60 !p-0">
            <div class="flex items-center gap-2.5 px-3 py-3">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-md text-sm font-semibold {{ $accent['chip'] }}">{{ $initial }}</span>
                <div class="min-w-0">
                    <p class="truncate text-sm font-medium text-slate-900">{{ $user->name }}</p>
                    <p class="truncate text-xs text-slate-500">{{ $user->email }}</p>
                </div>
            </div>
            <div class="border-t border-slate-200 p-1.5">
                @if ($user->username)
                    <a href="{{ route('profiles.show', $user->username) }}" class="menu-link flex items-center gap-2.5">
                        <svg class="{{ $ico }}" viewBox="0 0 24 24" {!! $svg !!}><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
                        {{ __('ui.view_profile') }}
                    </a>
                @endif
                <a href="{{ route('profile.edit') }}" class="menu-link flex items-center gap-2.5">
                    <svg class="{{ $ico }}" viewBox="0 0 24 24" {!! $svg !!}><path d="{{ $icons['gear'] }}"/></svg>
                    {{ __('ui.settings') }}
                </a>
                <a href="{{ route('home') }}" class="menu-link flex items-center gap-2.5">
                    <svg class="{{ $ico }}" viewBox="0 0 24 24" {!! $svg !!}><path d="M15 3h6v6M10 14 21 3M18 14v5a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h5"/></svg>
                    {{ __('ui.back_to_site') }}
                </a>
            </div>
            <div class="border-t border-slate-200 p-1.5">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="menu-link flex items-center gap-2.5">
                        <svg class="{{ $ico }}" viewBox="0 0 24 24" {!! $svg !!}><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/></svg>
                        {{ __('ui.logout') }}
                    </button>
                </form>
            </div>
        </div>
    </details>
</aside>

<header class="sticky top-0 z-20 border-b border-slate-200 bg-white/80 backdrop-blur">
    <div class="flex h-14 items-center gap-2 px-4 lg:px-6">
        <label for="sidebar-toggle" class="nav-link cursor-pointer !px-2 lg:hidden" aria-hidden="true">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 7h16M4 12h16M4 17h10"/></svg>
        </label>
        <button type="button" id="sidebar-collapse" class="nav-link hidden !px-2 lg:inline-flex" aria-label="{{ __('ui.toggle_sidebar') }}" title="{{ __('ui.toggle_sidebar') }}">
            <svg class="h-4 w-4" viewBox="0 0 24 24" {!! $svg !!}><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M9 4v16"/></svg>
        </button>
        <span class="mx-1 hidden h-4 w-px bg-slate-200 lg:block" aria-hidden="true"></span>
        <nav class="mr-auto flex min-w-0 items-center gap-1.5 text-sm" aria-label="breadcrumb">
            @if ($showPageTitle)
                <a href="{{ $panelHome }}" class="hidden shrink-0 text-slate-500 hover:text-slate-900 sm:inline">{{ __('ui.admin_panel') }}</a>
                <svg class="hidden h-3.5 w-3.5 shrink-0 text-slate-400 sm:block" viewBox="0 0 24 24" {!! $svg !!}><path d="m9 6 6 6-6 6"/></svg>
                <span class="truncate font-medium text-slate-900" aria-current="page">{{ $pageTitle }}</span>
            @else
                <span class="truncate font-medium text-slate-900" aria-current="page">{{ __('ui.admin_panel') }}</span>
            @endif
        </nav>
        <button type="button" data-search-open aria-haspopup="dialog" aria-label="{{ __('ui.search') }}" class="hidden h-8 w-56 items-center gap-2 rounded-md border border-slate-200 bg-white px-3 text-sm text-slate-400 shadow-sm transition hover:border-slate-300 md:flex">
            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" {!! $svg !!}><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
            <span class="mr-auto truncate">{{ __('ui.search') }}</span>
            <kbd class="rounded border border-slate-200 bg-slate-50 px-1.5 font-mono text-[10px] text-slate-500">Ctrl K</kbd>
        </button>
        <button type="button" data-search-open aria-haspopup="dialog" class="nav-link !px-2 md:hidden" aria-label="{{ __('ui.search') }}" title="{{ __('ui.search') }}">
            <svg class="h-5 w-5" viewBox="0 0 24 24" {!! $svg !!}><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
        </button>
        @include('layouts.partials.locale-menu')
        <a href="{{ route('notifications.index') }}" class="nav-link relative" aria-label="{{ __('ui.notifications_title') }}" title="{{ __('ui.notifications_title') }}">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 8a6 6 0 1 1 12 0c0 7 3 8 3 8H3s3-1 3-8M10 20a2 2 0 0 0 4 0"/></svg>
            @if ($unreadNotificationCount > 0)
                <span class="absolute right-0.5 top-0.5 rounded-full bg-red-600 px-1.5 text-[10px] font-bold text-white">{{ $unreadNotificationCount }}</span>
            @endif
        </a>
    </div>
</header>
