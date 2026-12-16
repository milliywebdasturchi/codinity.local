@extends('layouts.app')

@section('title', __('ui.home_title'))

@section('content')
    @php
        $counts = [
            'challenges' => \App\Models\Challenge::currentlyPublished()->count(),
            'projects' => \App\Models\Project::discoverable()->count(),
            'materials' => \App\Models\LearningMaterial::published()->count(),
            'questions' => \App\Models\InterviewQuestion::published()->count(),
        ];
        $technologies = \App\Models\Technology::query()->orderBy('name')->pluck('name');
        $levels = config('codinity.xp_levels');
        $xp = config('codinity.xp');
        $lastLevel = array_key_last($levels);
        $rows = [
            ['challenges.index', __('ui.nav_challenges'), __('ui.home_tile_challenges'), '{ }', $counts['challenges']],
            ['academy.index', __('ui.nav_academy'), __('ui.home_tile_academy'), 'Aa', $counts['materials']],
            ['projects.index', __('ui.nav_projects'), __('ui.home_tile_projects'), '</>', $counts['projects']],
            ['interview.index', __('ui.nav_interview_short'), __('ui.home_tile_interview'), '?!', $counts['questions']],
            ['forum.index', __('ui.nav_community'), __('ui.home_tile_community'), '@', null],
            ['plans.index', __('ui.plans_title'), __('ui.home_tile_plans'), '★', null],
        ];
    @endphp

    {{-- 1. Hero: centred, two-tone headline. --}}
    <section class="bg-white">
        <div class="container-page pb-12 pt-14 text-center sm:pt-20 lg:pt-24">
            <h1 class="mx-auto max-w-4xl text-4xl font-semibold leading-[1.1] tracking-tight text-stone-950 sm:text-5xl lg:text-6xl">
                {{ __('ui.home_hero_one') }} {{ __('ui.home_hero_mark') }}
                <span class="block text-stone-400">{{ __('ui.home_hero_two') }}</span>
            </h1>
            <p class="mx-auto mt-6 max-w-2xl text-base leading-7 text-stone-600 sm:text-lg">{{ __('ui.home_hero_text') }}</p>
            <div class="mt-8 flex flex-col items-center justify-center gap-3 sm:flex-row">
                <a href="{{ route('register') }}" class="inline-flex h-11 items-center justify-center gap-2 rounded-md bg-stone-950 px-6 text-sm font-medium text-white transition hover:bg-stone-800">{{ __('ui.hero_cta') }} <span aria-hidden="true">→</span></a>
                <a href="{{ route('challenges.index') }}" class="inline-flex h-11 items-center justify-center rounded-md border border-stone-200 bg-white px-6 text-sm font-medium text-stone-950 shadow-sm transition hover:bg-stone-50">{{ __('ui.home_path_pro_cta') }}</a>
            </div>
        </div>
    </section>

    {{-- 2. Product window: a challenge as a member sees it. --}}
    <section class="bg-white pb-16 lg:pb-24">
        <div class="container-page">
            <div class="mx-auto max-w-6xl rounded-2xl border border-stone-200 bg-stone-50 p-2 shadow-sm sm:p-3">
                <div class="overflow-hidden rounded-xl border border-stone-200 bg-white">
                    <div class="flex items-center gap-3 border-b border-stone-200 bg-stone-50 px-4 py-2.5">
                        <div class="flex gap-1.5" aria-hidden="true">
                            <span class="h-2.5 w-2.5 rounded-full bg-stone-300"></span>
                            <span class="h-2.5 w-2.5 rounded-full bg-stone-300"></span>
                            <span class="h-2.5 w-2.5 rounded-full bg-stone-300"></span>
                        </div>
                        <div class="min-w-0 flex-1 truncate rounded-md border border-stone-200 bg-white px-3 py-1 text-center font-mono text-xs text-stone-500">codinity.uz/challenges/sum-of-evens</div>
                    </div>
                    <div class="grid grid-cols-[minmax(0,1fr)] lg:grid-cols-[minmax(0,.85fr)_minmax(0,1.15fr)]">
                        <div class="p-6 sm:p-8">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="rounded-md border border-stone-200 bg-stone-50 px-2 py-0.5 text-xs font-medium text-stone-600">{{ __('ui.level_beginner') }}</span>
                                <span class="rounded-md border border-amber-200 bg-amber-50 px-2 py-0.5 font-mono text-xs font-medium text-amber-700">+{{ $xp['challenge'] }} XP</span>
                            </div>
                            <h2 class="mt-4 text-xl font-semibold text-stone-950">{{ __('ui.home_demo_title') }}</h2>
                            <p class="mt-2 text-sm leading-6 text-stone-600">{{ __('ui.home_demo_text') }}</p>
                            <ul class="mt-5 space-y-2.5 text-sm text-stone-600">
                                @foreach ([1, 2, 3] as $n)
                                    <li class="flex gap-3"><span class="mt-0.5 font-mono text-xs text-amber-600">0{{ $n }}</span><span>{{ __('ui.home_demo_rule_'.$n) }}</span></li>
                                @endforeach
                            </ul>
                        </div>
                        <div class="flex min-w-0 flex-col bg-stone-950 text-stone-300">
                            <div class="flex items-center justify-between border-b border-stone-800 px-4 py-2.5 font-mono text-xs text-stone-500">
                                <span>sumEvens.js</span>
                                <span>JavaScript</span>
                            </div>
                            <div class="flex-1 overflow-x-auto py-4 font-mono text-[13px] leading-7">
                                @php
                                    $code = [
                                        '<span class="text-amber-500">function</span> <span class="text-orange-200">sumEvens</span>(nums) {',
                                        '  <span class="text-amber-500">return</span> nums',
                                        '    .<span class="text-orange-200">filter</span>(n <span class="text-amber-500">=&gt;</span> n % <span class="text-amber-300">2</span> === <span class="text-amber-300">0</span>)',
                                        '    .<span class="text-orange-200">reduce</span>((sum, n) <span class="text-amber-500">=&gt;</span> sum + n, <span class="text-amber-300">0</span>);',
                                        '}',
                                        '',
                                        '<span class="text-stone-500">// sumEvens([1, 2, 3, 4]) → 6</span>',
                                    ];
                                @endphp
                                @foreach ($code as $line)
                                    <div class="flex whitespace-pre px-4">
                                        <span class="w-8 shrink-0 select-none pr-4 text-right text-stone-600">{{ $loop->iteration }}</span>
                                        <span>{!! $line !!}</span>
                                    </div>
                                @endforeach
                            </div>
                            <div class="flex items-center justify-between gap-3 border-t border-stone-800 px-4 py-3 font-mono text-xs">
                                <span class="text-stone-300"><span class="text-amber-500">✓</span> {{ __('ui.home_demo_passed') }}</span>
                                <span class="text-amber-500">+{{ $xp['challenge'] }} XP</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 3. Technologies strip. --}}
    @if ($technologies->isNotEmpty())
        <section class="border-y border-stone-200 bg-stone-50">
            <div class="container-page flex flex-col gap-3 py-6 sm:flex-row sm:items-start sm:gap-6">
                <span class="shrink-0 pt-1 font-mono text-xs uppercase tracking-wider text-stone-500">{{ __('ui.home_tech_label') }}</span>
                <ul class="flex flex-1 flex-wrap gap-2">
                    @foreach ($technologies as $name)
                        <li class="shrink-0 rounded-md border border-stone-200 bg-white px-2.5 py-1 font-mono text-xs text-stone-700">{{ $name }}</li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    {{-- 4. Everything on the platform, as a list. --}}
    <section id="features" class="bg-white py-16 lg:py-24">
        <div class="container-page">
            <div class="max-w-2xl">
                <p class="font-mono text-xs uppercase tracking-wider text-amber-700">{{ __('ui.features_eyebrow') }}</p>
                <h2 class="mt-3 text-3xl font-semibold tracking-tight text-stone-950 sm:text-4xl">{{ __('ui.features_title') }}</h2>
                <p class="mt-3 text-stone-600">{{ __('ui.features_text') }}</p>
            </div>
            <div class="mt-10 divide-y divide-stone-200 overflow-hidden rounded-xl border border-stone-200">
                @foreach ($rows as [$route, $title, $text, $glyph, $count])
                    <a href="{{ route($route) }}" class="group flex items-center gap-4 bg-white px-4 py-4 transition hover:bg-stone-50 sm:gap-5 sm:px-6 sm:py-5">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-md border border-stone-200 bg-stone-50 font-mono text-sm font-semibold text-stone-950 group-hover:bg-white">{{ $glyph }}</span>
                        <span class="min-w-0 flex-1">
                            <span class="block font-semibold text-stone-950">{{ $title }}</span>
                            <span class="mt-0.5 block text-sm text-stone-500 sm:truncate">{{ $text }}</span>
                        </span>
                        @if ($count !== null)
                            <span class="font-mono text-sm font-semibold text-stone-950">{{ $count }}</span>
                        @endif
                        <span class="text-stone-400 transition group-hover:translate-x-1 group-hover:text-stone-950" aria-hidden="true">→</span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 5. Read, write, try: two alternating blocks. --}}
    <section class="border-y border-stone-200 bg-[#fbf8f3]">
        <div class="container-page py-16 lg:py-24">
            <p class="font-mono text-xs uppercase tracking-wider text-amber-700">{{ __('ui.home_flow_eyebrow') }}</p>

            <div class="mt-8 grid items-center gap-10 lg:grid-cols-2 lg:gap-16">
                <div>
                    <p class="text-sm font-medium text-stone-500">{{ __('ui.home_path_new') }}</p>
                    <h2 class="mt-2 text-3xl font-semibold tracking-tight text-stone-950">{{ __('ui.home_academy_title') }}</h2>
                    <p class="mt-3 max-w-lg leading-7 text-stone-600">{{ __('ui.home_academy_text') }}</p>
                    <a href="{{ route('academy.index') }}" class="mt-6 inline-flex h-10 items-center justify-center gap-2 rounded-md bg-stone-950 px-5 text-sm font-medium text-white transition hover:bg-stone-800">{{ __('ui.home_path_new_cta') }} <span aria-hidden="true">→</span></a>
                </div>
                <div class="overflow-hidden rounded-xl border border-stone-200 bg-white shadow-sm">
                    <div class="border-b border-stone-200 bg-stone-50 px-4 py-2 font-mono text-xs text-stone-500">index.html</div>
                    <div class="overflow-x-auto px-4 py-4 font-mono text-[13px] leading-7 text-stone-700">
                        <div class="whitespace-pre"><span class="text-stone-400">&lt;</span><span class="text-amber-700">h1</span><span class="text-stone-400">&gt;</span>Salom, Codinity!<span class="text-stone-400">&lt;/</span><span class="text-amber-700">h1</span><span class="text-stone-400">&gt;</span></div>
                        <div class="whitespace-pre"><span class="text-stone-400">&lt;</span><span class="text-amber-700">p</span> <span class="text-stone-500">class</span>=<span class="text-orange-700">"lead"</span><span class="text-stone-400">&gt;</span>{{ __('ui.code_learn') }}<span class="text-stone-400">&lt;/</span><span class="text-amber-700">p</span><span class="text-stone-400">&gt;</span></div>
                    </div>
                    <div class="border-t border-stone-200 px-4 py-3">
                        <a href="{{ route('academy.index') }}" class="text-sm font-medium text-stone-950 hover:text-amber-700">{{ __('ui.home_try') }} →</a>
                    </div>
                </div>
            </div>

            <div class="mt-16 grid items-center gap-10 lg:grid-cols-2 lg:gap-16">
                <div class="overflow-hidden rounded-xl border border-stone-200 bg-white shadow-sm lg:order-1">
                    <div class="border-b border-stone-200 bg-stone-50 px-4 py-2 font-mono text-xs text-stone-500">interview.js</div>
                    <div class="overflow-x-auto px-4 py-4 font-mono text-[13px] leading-7 text-stone-700">
                        <div class="whitespace-pre"><span class="text-stone-500">// typeof null === ?</span></div>
                        <div class="whitespace-pre"><span class="text-amber-700">console</span>.<span class="text-stone-950">log</span>(<span class="text-amber-700">typeof</span> <span class="text-orange-700">null</span>);</div>
                        <div class="whitespace-pre text-stone-500">// "object"</div>
                    </div>
                    <div class="border-t border-stone-200 px-4 py-3">
                        <a href="{{ route('interview.index') }}" class="text-sm font-medium text-stone-950 hover:text-amber-700">{{ __('ui.home_try') }} →</a>
                    </div>
                </div>
                <div class="lg:order-2">
                    <p class="text-sm font-medium text-stone-500">{{ __('ui.home_path_pro') }}</p>
                    <h2 class="mt-2 text-3xl font-semibold tracking-tight text-stone-950">{{ __('ui.home_interview_title') }}</h2>
                    <p class="mt-3 max-w-lg leading-7 text-stone-600">{{ __('ui.home_interview_text') }}</p>
                    <a href="{{ route('interview.index') }}" class="mt-6 inline-flex h-10 items-center justify-center gap-2 rounded-md border border-stone-200 bg-white px-5 text-sm font-medium text-stone-950 shadow-sm transition hover:bg-stone-50">{{ __('ui.nav_interview_short') }} <span aria-hidden="true">→</span></a>
                </div>
            </div>
        </div>
    </section>

    {{-- 6. XP and levels. --}}
    <section class="bg-white py-16 lg:py-24">
        <div class="container-page grid gap-12 lg:grid-cols-[.9fr_1.1fr] lg:gap-16">
            <div>
                <p class="font-mono text-xs uppercase tracking-wider text-amber-700">XP</p>
                <h2 class="mt-3 text-3xl font-semibold tracking-tight text-stone-950 sm:text-4xl">{{ __('ui.home_ladder_title') }}</h2>
                <p class="mt-3 leading-7 text-stone-600">{{ __('ui.home_ladder_text') }}</p>
                <p class="mt-8 text-sm font-medium text-stone-500">{{ __('ui.home_xp_label') }}</p>
                <ul class="mt-3 divide-y divide-stone-200 rounded-xl border border-stone-200 text-sm">
                    @foreach (['challenge', 'project', 'answer', 'helpful', 'daily'] as $action)
                        <li class="flex items-center justify-between gap-3 px-4 py-3">
                            <span class="text-stone-700">{{ __('ui.home_xp_'.$action) }}</span>
                            <span class="font-mono font-semibold text-amber-700">+{{ $xp[$action] }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
            <div class="lg:pt-24">
                <p class="text-sm font-medium text-stone-500">{{ __('ui.home_levels_label') }}</p>
                <ol class="mt-3 grid grid-cols-5 items-end gap-2">
                    @foreach ($levels as $level => $from)
                        @php $isLast = $level === $lastLevel; @endphp
                        <li>
                            <div @class(['rounded-md', 'bg-stone-950' => $isLast, 'bg-stone-100' => $loop->index === 0, 'bg-stone-200' => $loop->index === 1, 'bg-stone-300' => $loop->index === 2, 'bg-stone-400' => $loop->index === 3]) style="height: {{ 2 + $loop->index * 1.5 }}rem"></div>
                            <p class="mt-3 truncate text-xs font-semibold text-stone-950 sm:text-sm">{{ __('ui.level_'.$level) }}</p>
                            <p @class(['mt-0.5 font-mono text-xs', 'text-amber-700' => $isLast, 'text-stone-500' => ! $isLast])>{{ $from }}+</p>
                        </li>
                    @endforeach
                </ol>
            </div>
        </div>
    </section>

    {{-- 7. How it works. --}}
    <section id="how-it-works" class="border-t border-stone-200 bg-stone-50 py-16 lg:py-24">
        <div class="container-page">
            <div class="mx-auto max-w-2xl text-center">
                <p class="font-mono text-xs uppercase tracking-wider text-amber-700">{{ __('ui.steps_eyebrow') }}</p>
                <h2 class="mt-3 text-3xl font-semibold tracking-tight text-stone-950 sm:text-4xl">{{ __('ui.steps_title') }}</h2>
                <p class="mt-3 text-stone-600">{{ __('ui.steps_text') }}</p>
            </div>
            <ol class="mt-12 grid gap-4 md:grid-cols-3">
                @foreach ([[__('ui.step_one'), __('ui.step_one_text')], [__('ui.step_two'), __('ui.step_two_text')], [__('ui.step_three'), __('ui.step_three_text')]] as [$title, $text])
                    <li class="rounded-xl border border-stone-200 bg-white p-6 sm:p-7">
                        <span class="font-mono text-sm font-semibold text-amber-700">{{ sprintf('%02d', $loop->iteration) }}</span>
                        <h3 class="mt-4 text-lg font-semibold text-stone-950">{{ $title }}</h3>
                        <p class="mt-2 text-sm leading-6 text-stone-600">{{ $text }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- 8. Closing call to action. --}}
    <section class="bg-white px-4 pb-8 pt-4 sm:px-6 lg:px-10">
        <div class="mx-auto max-w-page rounded-2xl bg-stone-950 px-6 py-14 text-center sm:px-12 sm:py-20">
            <h2 class="text-3xl font-semibold tracking-tight text-white sm:text-4xl">{{ __('ui.cta_title') }}</h2>
            <p class="mx-auto mt-4 max-w-xl text-orange-50/80">{{ __('ui.cta_text') }}</p>
            <a href="{{ route('register') }}" class="mt-8 inline-flex h-11 items-center justify-center gap-2 rounded-md bg-white px-7 text-sm font-medium text-stone-950 transition hover:bg-stone-100">{{ __('ui.hero_cta') }} <span aria-hidden="true">→</span></a>
        </div>
    </section>
@endsection
