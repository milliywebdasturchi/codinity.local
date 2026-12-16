{{-- Global search modal. Opened by any [data-search-open], Ctrl/Cmd+K or "/"; logic lives in resources/js/search-modal.js. --}}
<div id="search-modal" hidden role="dialog" aria-modal="true" aria-label="{{ __('ui.search') }}"
     data-url="{{ route('search.suggest') }}"
     data-hint="{{ __('ui.search_hint') }}"
     data-loading="{{ __('ui.search_loading') }}"
     data-empty="{{ __('ui.search_empty') }}"
     data-error="{{ __('ui.search_error') }}"
     class="fixed inset-0 z-50">
    <div data-search-close class="absolute inset-0 bg-stone-950/40 backdrop-blur-[2px]"></div>
    <div class="relative mx-auto flex max-h-[100dvh] w-full flex-col overflow-hidden border-stone-200 bg-white shadow-xl sm:mt-[10vh] sm:max-h-[75vh] sm:max-w-xl sm:rounded-xl sm:border">
        <div class="flex items-center gap-2 border-b border-stone-200 px-3">
            <svg class="h-4 w-4 shrink-0 text-stone-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
            <input id="search-modal-input" type="search" maxlength="100" autocomplete="off" autocapitalize="off" spellcheck="false"
                   role="combobox" aria-expanded="true" aria-controls="search-modal-results" aria-autocomplete="list"
                   placeholder="{{ __('ui.search_placeholder') }}" aria-label="{{ __('ui.search') }}"
                   class="h-12 min-w-0 flex-1 border-0 bg-transparent px-1 text-sm text-stone-900 placeholder:text-stone-400 focus:outline-none focus:ring-0 [&::-webkit-search-cancel-button]:hidden">
            <button type="button" data-search-close class="rounded-md p-1.5 text-stone-500 hover:bg-stone-100 hover:text-stone-900" aria-label="{{ __('ui.search_close') }}" title="{{ __('ui.search_close') }}">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
            </button>
        </div>
        <div id="search-modal-body" class="min-h-0 flex-1 overflow-y-auto">
            <p id="search-modal-status" class="px-4 py-6 text-center text-sm text-stone-500" role="status" aria-live="polite">{{ __('ui.search_hint') }}</p>
            <div id="search-modal-results" role="listbox" aria-label="{{ __('ui.search') }}" class="p-1.5"></div>
        </div>
        <p class="hidden border-t border-stone-200 bg-stone-50 px-4 py-2 font-mono text-[11px] text-stone-500 sm:block">{{ __('ui.search_keys') }}</p>
    </div>
</div>
