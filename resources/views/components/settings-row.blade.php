@props(['label', 'hint' => null, 'for' => null])

<div class="grid gap-3 px-5 py-4 sm:grid-cols-2 sm:gap-6 sm:px-6">
    <div>
        <label @if ($for) for="{{ $for }}" @endif class="block text-sm font-medium text-slate-900">{{ $label }}</label>
        @if ($hint)
            <p class="mt-1 text-sm text-slate-500">{{ $hint }}</p>
        @endif
    </div>
    <div class="min-w-0">{{ $slot }}</div>
</div>
