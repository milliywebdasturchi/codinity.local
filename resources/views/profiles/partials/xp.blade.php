@php($xp = app(\App\Services\XpService::class)->summary($user))
<div class="card">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <p class="eyebrow">{{ __('ui.developer_level') }}</p>
            <h2 class="mt-1 text-2xl font-semibold text-slate-900">{{ __('ui.level_'.$xp['level']) }}</h2>
        </div>
        <p class="rounded-md border border-amber-200 bg-amber-50 px-3 py-1.5 font-mono text-xl font-semibold text-amber-700">{{ $xp['total'] }} <span class="text-sm">XP</span></p>
    </div>
    <div class="mt-4 h-2 overflow-hidden rounded-full bg-slate-100" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $xp['progress'] }}">
        <div class="h-full rounded-full bg-stone-950" style="width: {{ max(2, $xp['progress']) }}%"></div>
    </div>
    <p class="mt-2 text-sm text-slate-500">
        @if ($xp['next'])
            {{ __('ui.xp_to_next', ['count' => $xp['next_at'] - $xp['total'], 'level' => __('ui.level_'.$xp['next'])]) }}
        @else
            {{ __('ui.xp_max') }}
        @endif
    </p>
    <ul @class(['mt-5 grid gap-2 text-sm sm:grid-cols-2', 'xl:grid-cols-1' => $xpCompact ?? false])>
        @foreach ($xp['counts'] as $action => $count)
            <li class="flex items-center gap-3 rounded-lg border border-slate-200 px-3 py-2.5">
                <span class="flex h-7 min-w-[2.5rem] items-center justify-center rounded-md border border-amber-200 bg-amber-50 px-1.5 font-mono text-xs font-medium text-amber-700">+{{ config('codinity.xp.'.$action) }}</span>
                <span class="min-w-0 flex-1 text-slate-600">{{ __('ui.xp_action_'.$action) }}</span>
                <span class="stat-num">{{ $count }}</span>
            </li>
        @endforeach
    </ul>
</div>