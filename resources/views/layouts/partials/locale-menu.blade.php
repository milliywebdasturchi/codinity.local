{{-- Globe menu: offers only the language the site is not currently in. --}}
@php
    $targetLocale = app()->getLocale() === 'uz' ? 'ru' : 'uz';
    $targetName = $targetLocale === 'ru' ? 'Русский' : "O'zbekcha";
@endphp
<details class="relative" data-dropdown data-locale-menu>
    <summary class="nav-link flex h-9 w-9 cursor-pointer list-none items-center justify-center p-0" aria-label="{{ __('ui.change_language') }}" title="{{ __('ui.change_language') }}">
        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M3 12h18"/><path d="M12 3a14 14 0 0 1 0 18 14 14 0 0 1 0-18Z"/></svg>
    </summary>
    <div class="menu-panel !w-44">
        <form action="{{ route('locale.update', $targetLocale) }}" method="POST">
            @csrf
            <button type="submit" class="menu-link" lang="{{ $targetLocale }}">{{ $targetName }}</button>
        </form>
    </div>
</details>
