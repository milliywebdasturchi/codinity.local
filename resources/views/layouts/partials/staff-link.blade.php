<li>
    <a href="{{ route($route, $parameters) }}" title="{{ $label }}" @class(['side-link sb-center', 'side-link-active' => $active]) @if ($active) aria-current="page" @endif>
        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $icons[$icon] }}"/></svg>
        <span class="sb-hide min-w-0 flex-1 truncate">{{ $label }}</span>
        @if (($badges[$route] ?? 0) > 0)
            <span class="sb-hide rounded-md bg-slate-900 px-1.5 text-xs font-medium leading-5 text-white">{{ $badges[$route] }}</span>
        @endif
    </a>
</li>
