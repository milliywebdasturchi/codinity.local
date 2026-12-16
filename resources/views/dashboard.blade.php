@extends('layouts.app')

@section('title', __('ui.dashboard'))

@section('content')
    <section class="container-page py-8">
        <header class="page-head flex flex-wrap items-end justify-between gap-4">
            <div>
                <span class="page-eyebrow">{{ now()->format('d.m.Y') }}</span>
                <h1 class="mt-2">{{ __('ui.dashboard_greeting', ['name' => $user->first_name ?: $user->name]) }}</h1>
                <div class="mt-3 flex flex-wrap gap-2">
                    @foreach ($user->roles as $role)
                        <span class="chip">{{ $role->name }}</span>
                    @endforeach
                    @if ($plan)
                        <span class="chip chip-peach">{{ __('ui.plans_current') }}: {{ $user->hasPremiumAccess() ? 'Premium' : $plan->localizedName() }}</span>
                    @endif
                </div>
            </div>
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('challenges.index') }}" class="btn-primary">{{ __('ui.dash_find_task') }} <span aria-hidden="true">→</span></a>
                @can('create', \App\Models\ForumTopic::class)
                    <a href="{{ route('forum.create') }}" class="btn-secondary">{{ __('ui.dash_ask') }}</a>
                @endcan
                <a href="{{ route('projects.create') }}" class="btn-secondary">+ {{ __('ui.create_project') }}</a>
            </div>
        </header>

        <dl class="mt-8 grid grid-cols-2 divide-slate-200 overflow-hidden rounded-xl border border-slate-200 bg-white lg:grid-cols-4 lg:divide-x">
            @foreach ($stats as [$label, $count])
                <div class="flex flex-col px-5 py-4 {{ $loop->index >= 2 ? 'border-t border-slate-200 lg:border-t-0' : '' }} {{ $loop->index % 2 === 1 ? 'border-l border-slate-200 lg:border-l-0' : '' }}">
                    <dt class="order-2 mt-1 text-xs text-slate-500">{{ $label }}</dt>
                    <dd class="stat-num text-2xl">{{ $count }}</dd>
                </div>
            @endforeach
        </dl>

        @if ($workspaces)
            <h2 class="mt-8 section-title">{{ __('ui.dash_work') }}</h2>
            <div class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($workspaces as [$label, $count, $url])
                    <a href="{{ $url }}" class="item-card flex-row items-center gap-3 p-4 sm:p-5">
                        <span class="flex h-11 min-w-[2.75rem] shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-slate-50 px-2 font-mono text-lg font-semibold text-slate-950">{{ $count }}</span>
                        <span class="text-sm font-medium leading-5 text-slate-700">{{ $label }}</span>
                    </a>
                @endforeach
            </div>
        @endif

        <div class="mt-6 grid gap-6 xl:grid-cols-[minmax(0,1fr)_minmax(0,26rem)]">
            <div class="grid gap-6 lg:grid-cols-2 xl:grid-cols-1 2xl:grid-cols-2">
                <div class="card">
                    <h2 class="section-title">{{ __('ui.dash_continue') }}</h2>
                    <ul class="mt-4 space-y-2">
                        @forelse ($activeTasks as $task)
                            <li><a href="{{ route('challenges.show', $task->challenge) }}" class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-slate-200 px-4 py-3 text-sm transition hover:border-slate-300 hover:bg-slate-50">
                                <span class="font-medium text-slate-900">{{ $task->challenge->title }}</span>
                                <span class="chip">{{ __('ui.participant_status_'.$task->status) }}</span>
                            </a></li>
                        @empty
                            <li class="empty-state py-8 text-sm text-slate-500">{{ __('ui.dash_no_active') }}</li>
                        @endforelse
                    </ul>
                </div>
                <div class="card">
                    <h2 class="section-title">{{ __('ui.dash_suggested') }}</h2>
                    <ul class="mt-4 space-y-2">
                        @forelse ($suggested as $challenge)
                            <li><a href="{{ route('challenges.show', $challenge) }}" class="block rounded-lg border border-slate-200 px-4 py-3 transition hover:border-slate-300 hover:bg-slate-50">
                                <span class="block text-sm font-medium text-slate-900">{{ $challenge->title }}</span>
                                <span class="mt-1 block text-xs text-slate-500">{{ __('ui.level_'.$challenge->difficulty) }} · {{ $challenge->is_premium ? __('ui.premium') : __('ui.free') }}</span>
                            </a></li>
                        @empty
                            <li class="empty-state py-8 text-sm text-slate-500">{{ __('ui.dash_no_suggested') }}</li>
                        @endforelse
                    </ul>
                </div>
            </div>
            <div>
                @include('profiles.partials.xp', ['xpCompact' => true])
            </div>
        </div>
    </section>
@endsection