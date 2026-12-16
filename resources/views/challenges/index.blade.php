@extends('layouts.app')

@section('title', __('ui.challenges_title'))

@php
    $difficultyText = [
        'beginner' => 'text-emerald-700',
        'junior' => 'text-amber-700',
        'middle' => 'text-red-700',
        'senior' => 'text-red-700',
        'expert' => 'text-red-700',
    ];
    $solvedTotal = $solvedTotals->sum();
    $catalogueTotal = $catalogueTotals->sum();
    $statusIcon = [
        'solved' => '<svg class="h-4 w-4 text-emerald-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><path d="m22 4-10 10.01-3-3"/></svg>',
        'attempted' => '<svg class="h-4 w-4 text-amber-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 3a9 9 0 0 0 0 18Z" fill="currentColor" stroke="none"/></svg>',
    ];
@endphp

@section('content')
    <section class="container-page py-10">
        <x-page-hero tone="sky" glyph="{ }" :eyebrow="__('ui.challenges_eyebrow')" :title="__('ui.challenges_title')" :text="__('ui.challenges_intro')" />

        {{-- Progress --}}
        <div class="mt-8 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
            <div class="rounded-xl border border-stone-200 bg-white px-4 py-3">
                <p class="font-mono text-[11px] uppercase tracking-wider text-stone-500">{{ auth()->check() ? __('ui.idx_solved_of') : __('ui.idx_total_label') }}</p>
                <p class="mt-1 font-mono text-xl font-semibold text-stone-950">
                    @auth{{ $solvedTotal }}<span class="text-stone-400"> / {{ $catalogueTotal }}</span>@else{{ $catalogueTotal }}@endauth
                </p>
            </div>
            @foreach ($difficulties as $difficulty)
                <div class="rounded-xl border border-stone-200 bg-white px-4 py-3">
                    <p class="font-mono text-[11px] uppercase tracking-wider {{ $difficultyText[$difficulty] }}">{{ __('ui.level_'.$difficulty) }}</p>
                    <p class="mt-1 font-mono text-xl font-semibold text-stone-950">
                        @auth{{ $solvedTotals[$difficulty] ?? 0 }}<span class="text-stone-400"> / {{ $catalogueTotals[$difficulty] ?? 0 }}</span>@else{{ $catalogueTotals[$difficulty] ?? 0 }}@endauth
                    </p>
                </div>
            @endforeach
        </div>

        {{-- Filters --}}
        <form method="GET" action="{{ route('challenges.index') }}" class="mt-6 grid gap-3 rounded-xl border border-stone-200 bg-white p-4 sm:grid-cols-2 lg:grid-cols-[minmax(0,1.5fr)_repeat(3,minmax(0,1fr))_auto] lg:items-end" aria-label="{{ __('ui.search') }}">
            <label class="block text-xs font-medium text-stone-700">{{ __('ui.search') }}
                <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="{{ __('ui.search_challenges') }}" class="field mt-1.5">
            </label>
            <label class="block text-xs font-medium text-stone-700">{{ __('ui.category') }}
                <select name="category" class="field mt-1.5">
                    <option value="">{{ __('ui.all_categories') }}</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->slug }}" @selected(($filters['category'] ?? '') === $category->slug)>{{ $category->localizedName() }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block text-xs font-medium text-stone-700">{{ __('ui.technology') }}
                <select name="technology" class="field mt-1.5">
                    <option value="">{{ __('ui.all_technologies') }}</option>
                    @foreach ($technologies as $technology)
                        <option value="{{ $technology->slug }}" @selected(($filters['technology'] ?? '') === $technology->slug)>{{ $technology->name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block text-xs font-medium text-stone-700">{{ __('ui.difficulty') }}
                <select name="difficulty" class="field mt-1.5">
                    <option value="">{{ __('ui.any_difficulty') }}</option>
                    @foreach ($difficulties as $difficulty)
                        <option value="{{ $difficulty }}" @selected(($filters['difficulty'] ?? '') === $difficulty)>{{ __('ui.level_'.$difficulty) }}</option>
                    @endforeach
                </select>
            </label>
            <div class="flex gap-2 sm:col-span-2 lg:col-span-1">
                <button type="submit" class="btn-primary !h-9">{{ __('ui.apply_filters') }}</button>
                <a href="{{ route('challenges.index') }}" class="btn-secondary">{{ __('ui.clear_filters') }}</a>
            </div>
        </form>

        {{-- Table --}}
        @if ($challenges->isNotEmpty())
            <div class="mt-6 overflow-x-auto rounded-xl border border-stone-200 bg-white">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-stone-200 bg-stone-50 text-xs text-stone-500">
                        <tr>
                            <th scope="col" class="w-14 px-4 py-3 text-center font-medium">{{ __('ui.idx_status') }}</th>
                            <th scope="col" class="px-4 py-3 font-medium">{{ __('ui.idx_title') }}</th>
                            <th scope="col" class="w-32 px-4 py-3 font-medium">{{ __('ui.difficulty') }}</th>
                            <th scope="col" class="hidden w-32 px-4 py-3 text-right font-medium sm:table-cell">{{ __('ui.idx_acceptance') }}</th>
                            <th scope="col" class="hidden w-56 px-4 py-3 font-medium md:table-cell">{{ __('ui.category') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($challenges as $challenge)
                            @php
                                $state = $progress[$challenge->id] ?? null;
                                $stateKey = $state === null ? null : (in_array($state, ['accepted', 'completed'], true) ? 'solved' : 'attempted');
                                $rate = $rates[$challenge->id] ?? null;
                            @endphp
                            <tr class="border-b border-stone-100 transition last:border-0 odd:bg-white even:bg-stone-50/60 hover:bg-stone-100/70">
                                <td class="px-4 py-3 text-center">
                                    @if ($stateKey)
                                        <span class="inline-flex" title="{{ __('ui.idx_state_'.$stateKey) }}" role="img" aria-label="{{ __('ui.idx_state_'.$stateKey) }}">{!! $statusIcon[$stateKey] !!}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <a href="{{ route('challenges.show', $challenge) }}" class="font-medium text-stone-900 transition hover:text-stone-600">
                                        <span class="font-mono text-stone-500">{{ $numbers[$challenge->id] ?? $challenge->id }}.</span> {{ $challenge->title }}
                                    </a>
                                    @if ($challenge->is_premium)
                                        <span class="chip chip-peach ml-2 font-mono">{{ __('ui.premium') }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 font-medium {{ $difficultyText[$challenge->difficulty] ?? 'text-stone-700' }}">{{ __('ui.level_'.$challenge->difficulty) }}</td>
                                <td class="hidden px-4 py-3 text-right font-mono text-stone-700 sm:table-cell">
                                    {{ $rate && $rate->total > 0 ? number_format($rate->accepted / $rate->total * 100, 1).'%' : '—' }}
                                </td>
                                <td class="hidden px-4 py-3 text-stone-600 md:table-cell">{{ $challenge->category->localizedName() }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-8">{{ $challenges->links() }}</div>
        @else
            <div class="empty-state mt-6">
                <h2 class="section-title">{{ __('ui.no_challenges') }}</h2>
                <p class="mt-2 text-sm text-stone-500">{{ __('ui.no_challenges_help') }}</p>
            </div>
        @endif
    </section>
@endsection
