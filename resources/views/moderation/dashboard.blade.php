@extends('layouts.app')

@section('title', __('ui.moderation_overview'))

@section('content')
    <section class="page">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <p class="page-eyebrow">{{ __('ui.moderation_greeting', ['name' => auth()->user()->first_name ?: auth()->user()->name]) }}</p>
                <h1 class="sr-only">{{ __('ui.moderation_overview') }}</h1>
            </div>
            <p class="rounded-md border border-slate-200 bg-white px-3 py-1.5 text-sm text-slate-600 shadow-sm">{{ now()->format('d.m.Y') }}</p>
        </div>

        <div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($counts as $key => [$count, $url])
                <a href="{{ $url }}" class="panel group flex items-center gap-4 p-5 transition hover:border-slate-300 hover:shadow-md">
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-slate-50 font-mono text-lg font-semibold text-slate-950">{{ $count }}</span>
                    <span class="min-w-0">
                        <span class="block text-sm font-semibold text-slate-800">{{ __('ui.moderation_count_'.$key) }}</span>
                        <span class="block text-xs text-slate-500 group-hover:text-slate-900">{{ __('ui.moderation_open') }} →</span>
                    </span>
                </a>
            @endforeach
        </div>

        <div class="mt-6 grid gap-4 xl:grid-cols-2">
            <div class="panel">
                <div class="panel-head flex items-center justify-between gap-3">
                    {{ __('ui.forum_reports') }}
                    <a href="{{ route('forum.reports') }}" class="text-sm font-medium text-slate-900">{{ __('ui.admin_view_all') }}</a>
                </div>
                <ul class="divide-y divide-slate-100">
                    @forelse ($reports as $report)
                        @php($content = $report->reportable)
                        @php($topic = $content instanceof \App\Models\ForumReply ? $content->topic : $content)
                        <li class="px-5 py-4">
                            <p class="break-words text-sm font-semibold text-slate-900">{{ $report->reason }}</p>
                            <p class="mt-1 text-xs text-slate-500">
                                {{ $report->user?->username ?: $report->user?->name }} · {{ $report->created_at->format('d.m.Y H:i') }}
                                @if ($topic)
                                    · <a href="{{ route('forum.show', $topic) }}" class="text-slate-900 hover:underline">{{ \Illuminate\Support\Str::limit($topic->title, 60) }}</a>
                                @endif
                            </p>
                        </li>
                    @empty
                        <li class="px-5 py-10 text-center text-sm text-slate-500">{{ __('ui.forum_no_reports') }}</li>
                    @endforelse
                </ul>
            </div>

            <div class="panel">
                <div class="panel-head flex items-center justify-between gap-3">
                    {{ __('ui.admin_stat_pending_challenges') }}
                    <a href="{{ route('challenge-management.index') }}" class="text-sm font-medium text-slate-900">{{ __('ui.admin_view_all') }}</a>
                </div>
                <ul class="divide-y divide-slate-100">
                    @forelse ($challenges as $challenge)
                        <li class="flex items-center gap-3 px-5 py-4">
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-sm font-semibold text-slate-900">{{ $challenge->title }}</span>
                                <span class="block text-xs text-slate-500">{{ $challenge->author?->name }} · {{ $challenge->updated_at->format('d.m.Y H:i') }}</span>
                            </span>
                            <a href="{{ route('challenge-management.index') }}" class="btn-small">{{ __('ui.moderation_open') }}</a>
                        </li>
                    @empty
                        <li class="px-5 py-10 text-center text-sm text-slate-500">{{ __('ui.moderation_nothing_waiting') }}</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </section>
@endsection
