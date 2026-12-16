@if ($paginator->hasPages())
    <nav class="flex flex-wrap items-center justify-between gap-3" aria-label="{{ __('ui.pagination') }}">
        @if ($paginator->onFirstPage())
            <span class="rounded-md border border-stone-200 px-4 py-2 text-sm text-stone-400">← {{ __('ui.page_previous') }}</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="rounded-md border border-stone-200 bg-white px-4 py-2 text-sm font-medium text-stone-900 shadow-sm transition hover:bg-stone-100">← {{ __('ui.page_previous') }}</a>
        @endif

        <span class="font-mono text-sm text-stone-500">{{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</span>

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="rounded-md border border-stone-200 bg-white px-4 py-2 text-sm font-medium text-stone-900 shadow-sm transition hover:bg-stone-100">{{ __('ui.page_next') }} →</a>
        @else
            <span class="rounded-md border border-stone-200 px-4 py-2 text-sm text-stone-400">{{ __('ui.page_next') }} →</span>
        @endif
    </nav>
@endif
