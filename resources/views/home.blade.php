@extends('layouts.app')

@section('title', __('ui.home_title'))

@section('content')
    <section class="relative isolate overflow-hidden">
        <div class="pointer-events-none absolute inset-0 -z-10 bg-[radial-gradient(ellipse_at_top_right,rgba(40,120,255,.2),transparent_42%),radial-gradient(ellipse_at_75%_65%,rgba(121,46,255,.13),transparent_35%)]"></div>
        <div class="mx-auto grid max-w-7xl items-center gap-14 px-5 pb-24 pt-20 md:grid-cols-[1.05fr_.95fr] md:pb-32 md:pt-28 lg:px-8">
            <div>
                <div class="mb-7 inline-flex items-center gap-2 rounded-full border border-blue-400/20 bg-blue-400/10 px-3.5 py-2 text-xs font-semibold tracking-wide text-blue-200">
                    <span class="h-2 w-2 rounded-full bg-blue-400"></span>
                    {{ __('ui.hero_badge') }}
                </div>
                <h1 class="max-w-3xl text-5xl font-black leading-[1.08] tracking-tight text-white sm:text-6xl lg:text-7xl">
                    {{ __('ui.hero_line_one') }}
                    <span class="bg-gradient-to-r from-blue-400 to-violet-400 bg-clip-text text-transparent">{{ __('ui.hero_line_two') }}</span>
                </h1>
                <p class="mt-7 max-w-xl text-lg leading-8 text-slate-300">{{ __('ui.hero_text') }}</p>
                <div class="mt-9 flex flex-col gap-3 sm:flex-row">
                    <a href="{{ route('register') }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-500 px-6 py-3.5 font-bold text-white shadow-xl shadow-blue-500/20 transition hover:-translate-y-0.5 hover:bg-blue-400">
                        {{ __('ui.hero_cta') }} <span aria-hidden="true">→</span>
                    </a>
                    <a href="#features" class="inline-flex items-center justify-center rounded-xl border border-white/10 px-6 py-3.5 font-semibold text-slate-200 transition hover:border-white/25 hover:bg-white/5">{{ __('ui.hero_secondary') }}</a>
                </div>
                <div class="mt-10 flex items-center gap-3 text-sm text-slate-400">
                    <div class="flex -space-x-2">
                        <span class="flex h-8 w-8 items-center justify-center rounded-full border-2 border-slate-950 bg-blue-400 text-xs font-bold text-slate-950">C</span>
                        <span class="flex h-8 w-8 items-center justify-center rounded-full border-2 border-slate-950 bg-violet-400 text-xs font-bold text-slate-950">&lt;/&gt;</span>
                        <span class="flex h-8 w-8 items-center justify-center rounded-full border-2 border-slate-950 bg-cyan-300 text-xs font-bold text-slate-950">+</span>
                    </div>
                    <span>{{ __('ui.hero_community') }}</span>
                </div>
            </div>

            <div class="relative mx-auto w-full max-w-xl">
                <div class="absolute -inset-5 rounded-[2rem] bg-gradient-to-br from-blue-500/20 to-violet-500/20 blur-2xl"></div>
                <div class="relative overflow-hidden rounded-2xl border border-white/10 bg-slate-900/90 shadow-2xl shadow-black/30">
                    <div class="flex items-center justify-between border-b border-white/10 px-5 py-4">
                        <div class="flex gap-2"><span class="h-2.5 w-2.5 rounded-full bg-rose-400"></span><span class="h-2.5 w-2.5 rounded-full bg-amber-300"></span><span class="h-2.5 w-2.5 rounded-full bg-emerald-400"></span></div>
                        <span class="text-xs font-medium text-slate-500">codinity.dev / challenge</span>
                        <span class="text-xs text-slate-500">•••</span>
                    </div>
                    <div class="p-6 sm:p-8">
                        <div class="mb-6 flex items-start justify-between gap-4">
                            <div>
                                <span class="text-xs font-bold uppercase tracking-[.18em] text-blue-300">{{ __('ui.demo_label') }}</span>
                                <h2 class="mt-2 text-xl font-bold text-white">{{ __('ui.demo_title') }}</h2>
                            </div>
                            <span class="rounded-full border border-emerald-400/20 bg-emerald-400/10 px-3 py-1 text-xs font-semibold text-emerald-300">{{ __('ui.demo_level') }}</span>
                        </div>
                        <div class="space-y-3 font-mono text-sm leading-7">
                            <div><span class="text-violet-300">const</span> <span class="text-blue-200">community</span> = {</div>
                            <div class="pl-5"><span class="text-slate-400">learn:</span> <span class="text-emerald-300">"{{ __('ui.code_learn') }}"</span>,</div>
                            <div class="pl-5"><span class="text-slate-400">build:</span> <span class="text-emerald-300">"{{ __('ui.code_build') }}"</span>,</div>
                            <div class="pl-5"><span class="text-slate-400">grow:</span> <span class="text-emerald-300">"{{ __('ui.code_grow') }}"</span></div>
                            <div>};</div>
                        </div>
                        <div class="mt-7 rounded-xl border border-white/5 bg-slate-950/70 p-4">
                            <div class="mb-3 flex items-center justify-between text-xs text-slate-500"><span>{{ __('ui.progress') }}</span><span>3 / 5</span></div>
                            <div class="h-1.5 overflow-hidden rounded-full bg-slate-800"><div class="h-full w-3/5 rounded-full bg-gradient-to-r from-blue-400 to-violet-400"></div></div>
                            <div class="mt-4 flex items-center gap-3">
                                <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-violet-400/10 text-violet-300">✓</span>
                                <div><p class="text-sm font-semibold text-white">{{ __('ui.demo_task') }}</p><p class="mt-0.5 text-xs text-slate-500">{{ __('ui.demo_status') }}</p></div>
                                <span class="ml-auto text-xs font-semibold text-emerald-300">+120 XP</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section id="features" class="border-y border-white/5 bg-slate-900/45">
        <div class="mx-auto max-w-7xl px-5 py-20 lg:px-8">
            <div class="mx-auto max-w-2xl text-center">
                <span class="text-sm font-bold uppercase tracking-[.2em] text-blue-300">{{ __('ui.features_eyebrow') }}</span>
                <h2 class="mt-4 text-3xl font-extrabold tracking-tight text-white sm:text-4xl">{{ __('ui.features_title') }}</h2>
                <p class="mt-4 text-slate-400">{{ __('ui.features_text') }}</p>
            </div>
            <div class="mt-12 grid gap-5 md:grid-cols-2 lg:grid-cols-4">
                @foreach ([
                    ['icon' => '</>', 'title' => __('ui.feature_challenges'), 'text' => __('ui.feature_challenges_text'), 'color' => 'text-blue-300 bg-blue-400/10'],
                    ['icon' => '⌘', 'title' => __('ui.feature_projects'), 'text' => __('ui.feature_projects_text'), 'color' => 'text-violet-300 bg-violet-400/10'],
                    ['icon' => '↗', 'title' => __('ui.feature_learning'), 'text' => __('ui.feature_learning_text'), 'color' => 'text-cyan-300 bg-cyan-400/10'],
                    ['icon' => '◎', 'title' => __('ui.feature_community'), 'text' => __('ui.feature_community_text'), 'color' => 'text-fuchsia-300 bg-fuchsia-400/10'],
                ] as $feature)
                    <article class="rounded-2xl border border-white/5 bg-slate-900/80 p-6 transition hover:-translate-y-1 hover:border-blue-400/20">
                        <div class="flex h-11 w-11 items-center justify-center rounded-xl {{ $feature['color'] }} font-mono text-lg font-bold">{{ $feature['icon'] }}</div>
                        <h3 class="mt-5 text-lg font-bold text-white">{{ $feature['title'] }}</h3>
                        <p class="mt-2 text-sm leading-6 text-slate-400">{{ $feature['text'] }}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <section id="how-it-works" class="mx-auto max-w-7xl px-5 py-20 lg:px-8">
        <div class="grid gap-12 md:grid-cols-[.8fr_1.2fr] md:items-center">
            <div>
                <span class="text-sm font-bold uppercase tracking-[.2em] text-violet-300">{{ __('ui.steps_eyebrow') }}</span>
                <h2 class="mt-4 text-3xl font-extrabold tracking-tight text-white sm:text-4xl">{{ __('ui.steps_title') }}</h2>
                <p class="mt-4 leading-7 text-slate-400">{{ __('ui.steps_text') }}</p>
                <a href="{{ route('register') }}" class="mt-7 inline-flex items-center gap-2 font-semibold text-blue-300 transition hover:text-blue-200">{{ __('ui.steps_cta') }} <span aria-hidden="true">→</span></a>
            </div>
            <div class="space-y-4">
                @foreach ([
                    ['number' => '01', 'title' => __('ui.step_one'), 'text' => __('ui.step_one_text')],
                    ['number' => '02', 'title' => __('ui.step_two'), 'text' => __('ui.step_two_text')],
                    ['number' => '03', 'title' => __('ui.step_three'), 'text' => __('ui.step_three_text')],
                ] as $step)
                    <div class="flex gap-5 rounded-2xl border border-white/5 bg-slate-900/65 p-5 sm:p-6">
                        <span class="font-mono text-sm font-bold text-blue-300">{{ $step['number'] }}</span>
                        <div><h3 class="font-bold text-white">{{ $step['title'] }}</h3><p class="mt-1 text-sm leading-6 text-slate-400">{{ $step['text'] }}</p></div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <section class="px-5 pb-20 lg:px-8">
        <div class="mx-auto max-w-7xl overflow-hidden rounded-3xl border border-blue-400/15 bg-gradient-to-br from-blue-500/15 via-slate-900 to-violet-500/10 px-6 py-12 text-center sm:px-12 sm:py-16">
            <h2 class="text-3xl font-extrabold tracking-tight text-white sm:text-4xl">{{ __('ui.cta_title') }}</h2>
            <p class="mx-auto mt-4 max-w-xl text-slate-300">{{ __('ui.cta_text') }}</p>
            <a href="{{ route('register') }}" class="mt-8 inline-flex rounded-xl bg-white px-6 py-3.5 font-bold text-slate-950 transition hover:bg-blue-100">{{ __('ui.hero_cta') }}</a>
        </div>
    </section>
@endsection
