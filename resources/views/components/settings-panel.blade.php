@props([
    'name',
    'title',
    'description' => null,
    'save' => null,
    'action' => null,
    'method' => 'POST',
    'enctype' => null,
    'hasError' => false,
    'resetLabel' => null,
    'heading' => null,
    'cardDescription' => null,
])

{{-- One settings panel. With `action` the card itself is the form; without it the panel lives inside a surrounding form. --}}
<section data-settings-panel="{{ $name }}" @if ($hasError) data-settings-error @endif>
    <div class="mb-5">
        <div class="flex flex-wrap items-center gap-2">
            <h1 class="text-xl font-semibold tracking-tight text-slate-900">{{ $title }}</h1>
            @isset($badge)
                {{ $badge }}
            @endisset
        </div>
        @if ($description)
            <p class="mt-1 text-sm text-slate-500">{{ $description }}</p>
        @endif
    </div>

    @if ($action)
        <form method="POST" action="{{ $action }}" @if ($enctype) enctype="{{ $enctype }}" @endif class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            @csrf
            @if (strtoupper($method) !== 'POST')
                @method($method)
            @endif
    @else
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
    @endif
        {{-- Card header only when it adds something beyond the page title. --}}
        @php($showHeading = $heading && $heading !== $title)
        @if ($showHeading || $cardDescription)
            <div class="px-5 py-4 sm:px-6">
                @if ($showHeading)
                    <h2 class="text-sm font-semibold text-slate-900">{{ $heading }}</h2>
                @endif
                @if ($cardDescription)
                    <p @class(['text-sm text-slate-500', 'mt-1' => $showHeading])>{{ $cardDescription }}</p>
                @endif
            </div>
        @endif
        <div @class(['divide-y divide-slate-200', 'border-t border-slate-200' => $showHeading || $cardDescription])>
            {{ $slot }}
        </div>
        @if ($save)
            <div class="flex flex-col-reverse gap-3 border-t border-slate-200 bg-slate-50 px-5 py-4 sm:flex-row sm:items-center sm:justify-end sm:px-6">
                @isset($footerStart)
                    <div class="sm:mr-auto">{{ $footerStart }}</div>
                @endisset
                <button type="reset" class="btn-secondary">{{ $resetLabel ?? __('ui.cancel') }}</button>
                <button type="submit" class="btn-primary">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                    {{ $save }}
                </button>
            </div>
        @endif
    @if ($action)
        </form>
    @else
        </div>
    @endif
</section>
