@extends('layouts.app')

@section('title', __('ui.plans_title'))

@section('content')
    <section class="container-page py-8">
        <x-page-hero tone="lemon" glyph="★" :title="__('ui.plans_title')" :text="__('ui.plans_intro')" />

        @auth
            <div class="mx-auto mt-6 max-w-5xl rounded-xl border border-stone-200 bg-stone-50 p-5 text-sm text-stone-900">
                <p class="font-semibold">{{ __('ui.plans_current') }}: <span class="font-mono">{{ $currentPlan?->localizedName() ?? '—' }}</span></p>
                @if ($subscription)
                    <p class="mt-2 font-mono text-stone-600">{{ $subscription->ends_at ? __('ui.plans_until', ['date' => $subscription->ends_at->format('d.m.Y')]) : __('ui.plans_unlimited_term') }}</p>
                @endif
            </div>
        @endauth

        <div class="mx-auto mt-6 grid max-w-5xl gap-5 md:grid-cols-2">
            @foreach ($plans as $plan)
                @php($featured = (bool) $plan->price)
                <article @class(['relative overflow-hidden rounded-2xl border p-7 sm:p-9', 'border-stone-900 bg-[#fbf8f3] ring-1 ring-stone-900' => $featured, 'border-stone-200 bg-white' => ! $featured])>
                    @if ($currentPlan?->is($plan))
                        <span class="chip absolute right-6 top-6 border border-emerald-200 bg-emerald-50 font-mono text-emerald-700">✓ {{ __('ui.plans_current') }}</span>
                    @endif
                    <h2 class="text-xl font-semibold text-stone-950">{{ $featured ? '★ ' : '' }}{{ $plan->localizedName() }}</h2>
                    <p class="mt-4 font-mono text-4xl font-semibold text-stone-950">{{ $plan->price ? number_format($plan->price, 0, '.', ' ').' '.__('ui.plans_currency') : __('ui.free') }}</p>
                    <ul class="mt-6 space-y-3 border-t border-dashed border-stone-300 pt-6 text-sm text-stone-700">
                        @foreach ($plan->localizedFeatures() as $feature)
                            <li class="flex gap-2"><span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full border border-emerald-200 bg-emerald-50 font-mono text-xs font-semibold text-emerald-700">✓</span> {{ $feature }}</li>
                        @endforeach
                        <li class="font-mono text-stone-500">{{ $plan->active_challenge_limit ? __('ui.plans_limit', ['count' => $plan->active_challenge_limit]) : __('ui.plans_no_limit') }}</li>
                    </ul>
                </article>
            @endforeach
        </div>
        <p class="mx-auto mt-6 max-w-5xl text-center text-sm text-stone-500">{{ __('ui.plans_payment_note') }}</p>
    </section>
@endsection
