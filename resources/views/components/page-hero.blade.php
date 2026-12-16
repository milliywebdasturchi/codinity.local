@props(['tone' => 'sky', 'eyebrow' => null, 'title', 'text' => null, 'glyph' => null, 'back' => null])

{{-- Neutral page header. `tone` is kept for compatibility with existing callers; the look is the same for all of them. --}}
<div {{ $attributes->class(['relative rounded-2xl border border-stone-200 bg-[#fbf8f3] px-5 py-7 sm:px-9 sm:py-9']) }}>
    @if ($glyph)
        <span class="pointer-events-none absolute right-8 top-1/2 hidden h-20 w-20 -translate-y-1/2 items-center justify-center rounded-xl border border-stone-200 bg-white font-mono text-2xl font-semibold text-stone-950 md:flex" aria-hidden="true">{{ $glyph }}</span>
    @endif
    <div @class(['max-w-3xl', 'md:pr-32' => $glyph])>
        @if ($back)
            <a href="{{ $back[0] }}" class="mb-3 inline-flex items-center gap-1 text-sm font-medium text-stone-600 hover:text-stone-950"><span aria-hidden="true">←</span> {{ $back[1] }}</a>
        @endif
        @if ($eyebrow)
            <p class="font-mono text-xs uppercase tracking-wider text-amber-700">{{ $eyebrow }}</p>
        @endif
        <h1 class="mt-2 break-words text-3xl font-semibold leading-tight tracking-tight text-stone-950 sm:text-4xl">{{ $title }}</h1>
        @if ($text)
            <p class="mt-3 max-w-2xl leading-7 text-stone-600">{{ $text }}</p>
        @endif
        @isset($meta)
            <div class="mt-4 flex flex-wrap items-center gap-2">{{ $meta }}</div>
        @endisset
    </div>
    @if (trim($slot) !== '')
        <div class="mt-6 flex flex-wrap items-center gap-3">{{ $slot }}</div>
    @endif
</div>
