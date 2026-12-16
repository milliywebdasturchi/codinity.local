@extends('layouts.app')

@section('title', __('ui.admin_panel'))

@section('content')
    @php
        $percent = $stats['users'] > 0 ? (int) round($verified * 100 / $stats['users']) : 0;

        $mix = collect([
            ['challenges', 'bg-slate-900'],
            ['projects', 'bg-amber-600'],
            ['materials', 'bg-stone-400'],
            ['questions', 'bg-stone-600'],
            ['topics', 'bg-stone-200'],
        ]);
        $mixTotal = max(1, $mix->sum(fn ($item) => $stats[$item[0]]));

        $max = (int) (ceil(max(1, max($userSeries), max($submissionSeries)) / 4) * 4);
        $x = fn (int $index) => round(40 + $index * 750 / (count($userSeries) - 1), 1);
        $y = fn (int $value) => round(200 - $value * 190 / $max, 1);
        $line = fn (array $values) => collect($values)->map(fn ($value, $index) => $x($index).','.$y($value))->implode(' ');
        $chart = [
            ['label' => __('ui.admin_new_users'), 'values' => $userSeries, 'color' => '#1c1917', 'dot' => 'bg-slate-900'],
            ['label' => __('ui.admin_stat_submissions'), 'values' => $submissionSeries, 'color' => '#d97706', 'dot' => 'bg-amber-600'],
        ];
    @endphp

    <section class="px-4 py-6 lg:px-6">
        <h1 class="sr-only">{{ __('ui.admin_panel') }} / {{ __('ui.admin_overview') }}</h1>

        <div class="mt-4 grid gap-4 xl:grid-cols-3">
            <div class="panel p-5">
                <h2 class="font-semibold text-slate-900">{{ __('ui.admin_verified') }}</h2>
                <p class="stat-num mt-3 text-5xl tracking-tight">{{ $percent }}%</p>
                <p class="mt-3 text-sm text-slate-500">{{ __('ui.admin_verified_help', ['count' => $verified, 'total' => $stats['users']]) }}</p>
                <div class="mt-4 grid grid-cols-3 gap-3">
                    @foreach ($roles as $role)
                        <div class="rounded-md border border-slate-200 bg-slate-50 p-3">
                            <p class="truncate text-xs text-slate-600" title="{{ $role->name }}">{{ $role->name }}</p>
                            <p class="stat-num mt-1 text-lg">{{ $role->users_count }}</p>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="panel flex flex-col">
                <div class="flex-1 p-5">
                    <h2 class="font-semibold text-slate-900">{{ __('ui.admin_content_mix') }}</h2>
                    <div class="mt-4 flex h-1.5 gap-0.5 overflow-hidden rounded-full bg-slate-100" aria-hidden="true">
                        @foreach ($mix as [$key, $color])
                            <span class="{{ $color }}" style="width: {{ $stats[$key] * 100 / $mixTotal }}%"></span>
                        @endforeach
                    </div>
                    <ul class="mt-4 space-y-3 text-sm">
                        @foreach ($mix as [$key, $color])
                            <li class="flex items-center gap-2">
                                <span class="h-2.5 w-2.5 rounded-sm {{ $color }}"></span>
                                <span class="mr-auto text-slate-700">{{ __('ui.admin_stat_'.$key) }}</span>
                                <span class="font-mono text-slate-500">{{ $stats[$key] }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
                <a href="{{ route('admin.reports') }}" class="border-t border-slate-200 py-3 text-center text-sm font-medium text-slate-900 hover:bg-slate-50">{{ __('ui.admin_reports') }}</a>
            </div>

            <div class="panel p-5">
                <h2 class="font-semibold text-slate-900">{{ __('ui.admin_stat_users') }}</h2>
                <p class="stat-num mt-2 text-3xl">{{ $stats['users'] }}</p>
                <ul class="mt-4 divide-y divide-slate-100 text-sm">
                    @foreach ([
                        ['blocked_users', route('admin.users.index', ['state' => 'blocked'])],
                        ['pending_challenges', route('challenge-management.index')],
                        ['pending_reports', route('forum.reports')],
                    ] as [$key, $url])
                        <li>
                            <a href="{{ $url }}" class="flex justify-between gap-3 py-3 text-slate-700 hover:text-slate-900">
                                <span>{{ __('ui.admin_stat_'.$key) }}</span>
                                <span class="font-mono font-semibold text-slate-900">{{ $stats[$key] }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>

        <div class="panel mt-4 p-5">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 class="font-semibold text-slate-900">{{ __('ui.admin_activity') }}</h2>
                    <p class="mt-1 text-sm text-slate-500">{{ $days->first()->format('d.m.Y') }} – {{ $days->last()->format('d.m.Y') }}</p>
                </div>
                <ul class="flex flex-wrap gap-4 text-sm text-slate-600">
                    @foreach ($chart as $item)
                        <li class="flex items-center gap-2">
                            <span class="h-2.5 w-2.5 rounded-sm {{ $item['dot'] }}"></span>
                            {{ $item['label'] }}: <span class="font-mono font-semibold text-slate-900">{{ array_sum($item['values']) }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
            <div class="mt-4 overflow-x-auto">
                <svg viewBox="0 0 800 225" class="w-full min-w-[36rem]" role="img" aria-label="{{ __('ui.admin_activity') }}">
                    @foreach (range(0, 4) as $step)
                        <line x1="40" x2="790" y1="{{ $y($max / 4 * $step) }}" y2="{{ $y($max / 4 * $step) }}" stroke="#e7e5e4" />
                        <text x="30" y="{{ $y($max / 4 * $step) + 3 }}" text-anchor="end" font-size="10" fill="#78716c">{{ $max / 4 * $step }}</text>
                    @endforeach
                    @foreach ($chart as $item)
                        <polygon points="40,200 {{ $line($item['values']) }} 790,200" fill="{{ $item['color'] }}" fill-opacity="0.14" />
                        <polyline points="{{ $line($item['values']) }}" fill="none" stroke="{{ $item['color'] }}" stroke-width="2" stroke-linejoin="round" />
                        @foreach ($item['values'] as $index => $value)
                            <circle cx="{{ $x($index) }}" cy="{{ $y($value) }}" r="3.5" fill="{{ $item['color'] }}" fill-opacity="{{ $value > 0 ? 1 : 0 }}">
                                <title>{{ $days[$index]->format('d.m') }} · {{ $item['label'] }}: {{ $value }}</title>
                            </circle>
                        @endforeach
                    @endforeach
                    @foreach ($days as $index => $day)
                        @if ($index % 5 === 0)
                            <text x="{{ $x($index) }}" y="219" text-anchor="middle" font-size="10" fill="#78716c">{{ $day->format('d.m') }}</text>
                        @endif
                    @endforeach
                </svg>
            </div>
        </div>

        <div class="panel mt-4">
            <div class="flex flex-wrap items-center justify-between gap-3 p-5">
                <h2 class="font-semibold text-slate-900">{{ __('ui.admin_recent_users') }}</h2>
                <form method="GET" action="{{ route('admin.users.index') }}" role="search">
                    <input type="search" name="q" maxlength="100" placeholder="{{ __('ui.search') }}" aria-label="{{ __('ui.search') }}" class="field w-56">
                </form>
            </div>
            @include('admin.partials.user-table', ['accounts' => $recentUsers])
            <a href="{{ route('admin.users.index') }}" class="block border-t border-slate-200 py-3 text-center text-sm font-medium text-slate-900 hover:bg-slate-50">{{ __('ui.admin_view_all') }}</a>
        </div>
    </section>
@endsection
