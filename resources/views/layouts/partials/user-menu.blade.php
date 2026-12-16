    @php
        $displayName = trim(($user->first_name ?: $user->name).' '.($user->last_name ?? '')) ?: $user->name;
        $initial = mb_strtoupper(mb_substr($user->first_name ?: $user->name, 0, 1));
        $ico = 'h-4 w-4 shrink-0 text-slate-500';
    @endphp
    <details class="relative" data-dropdown>
        <summary class="flex h-9 w-9 cursor-pointer list-none items-center justify-center rounded-full hover:bg-slate-100" aria-label="{{ $displayName }}">
            <span class="flex h-8 w-8 items-center justify-center rounded-full bg-slate-900 text-sm font-semibold text-white">{{ $initial }}</span>
        </summary>
        <div class="menu-panel !mt-2 !w-72 !p-0">
            <div class="flex items-center gap-3 px-4 py-3.5">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-slate-900 text-base font-semibold text-white">{{ $initial }}</span>
                <div class="min-w-0">
                    <p class="truncate text-sm font-semibold text-slate-900">{{ $displayName }}</p>
                    <p class="truncate text-sm text-slate-500">{{ $user->email }}</p>
                </div>
            </div>
            <div class="border-t border-slate-200 p-1.5">
                @if ($user->username)
                    <a href="{{ route('profiles.show', $user->username) }}" class="menu-link flex items-center gap-2.5">
                        <svg class="{{ $ico }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
                        {{ __('ui.view_profile') }}
                    </a>
                @endif
                <a href="{{ route('dashboard') }}" class="menu-link flex items-center gap-2.5">
                    <svg class="{{ $ico }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>
                    {{ __('ui.dashboard') }}
                </a>
                <a href="{{ route('bookmarks.index') }}" class="menu-link flex items-center gap-2.5">
                    <svg class="{{ $ico }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m19 21-7-4-7 4V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/></svg>
                    {{ __('ui.saved_items') }}
                </a>
                <a href="{{ route('plans.index') }}" class="menu-link flex items-center gap-2.5">
                    <svg class="{{ $ico }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                    {{ __('ui.plans_mine') }}
                </a>
                <a href="{{ route('profile.edit') }}" class="menu-link flex items-center gap-2.5">
                    <svg class="{{ $ico }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12.2 2h-.4a2 2 0 0 0-2 2v.2a2 2 0 0 1-1 1.7l-.4.3a2 2 0 0 1-2 0l-.2-.1a2 2 0 0 0-2.7.7l-.2.4a2 2 0 0 0 .7 2.7l.2.1a2 2 0 0 1 1 1.7v.5a2 2 0 0 1-1 1.7l-.2.1a2 2 0 0 0-.7 2.7l.2.4a2 2 0 0 0 2.7.7l.2-.1a2 2 0 0 1 2 0l.4.3a2 2 0 0 1 1 1.7v.2a2 2 0 0 0 2 2h.4a2 2 0 0 0 2-2v-.2a2 2 0 0 1 1-1.7l.4-.3a2 2 0 0 1 2 0l.2.1a2 2 0 0 0 2.7-.7l.2-.4a2 2 0 0 0-.7-2.7l-.2-.1a2 2 0 0 1-1-1.7v-.5a2 2 0 0 1 1-1.7l.2-.1a2 2 0 0 0 .7-2.7l-.2-.4a2 2 0 0 0-2.7-.7l-.2.1a2 2 0 0 1-2 0l-.4-.3a2 2 0 0 1-1-1.7V4a2 2 0 0 0-2-2z"/><circle cx="12" cy="12" r="3"/></svg>
                    {{ __('ui.settings') }}
                </a>
            </div>
            @canany(['viewAny', 'create'], \App\Models\Challenge::class)
                <div class="border-t border-slate-200 p-1.5">
                    @can('viewAny', \App\Models\Challenge::class)
                        <a href="{{ route('challenge-management.index') }}" class="menu-link">{{ __('ui.challenge_management') }}</a>
                    @endcan
                    @can('viewAny', \App\Models\LearningMaterial::class)
                        <a href="{{ route('academy-management.index') }}" class="menu-link">{{ __('ui.manage_academy_short') }}</a>
                        <a href="{{ route('interview-management.index') }}" class="menu-link">{{ __('ui.manage_interview_short') }}</a>
                    @endcan
                </div>
            @endcanany
            <div class="border-t border-slate-200 p-1.5">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="menu-link flex items-center gap-2.5">
                        <svg class="{{ $ico }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/></svg>
                        {{ __('ui.logout') }}
                    </button>
                </form>
            </div>
        </div>
    </details>
