@extends('layouts.app')

@section('title', __('ui.forum_reports'))

@section('content')
    <section class="container-page py-8">
        <h1 class="sr-only">{{ __('ui.forum_reports') }}</h1>
        <div class="space-y-4">
            @forelse ($reports as $report)
                @php($content = $report->reportable)
                @php($topic = $content instanceof \App\Models\ForumReply ? $content->topic : $content)
                <article class="card">
                    <p class="font-mono text-xs text-stone-500">{{ $report->user->username ?: $report->user->name }} · {{ $report->created_at->format('d.m.Y H:i') }}</p>
                    <p class="mt-2 break-all text-sm font-semibold text-slate-900">{{ $report->reason }}</p>
                    @if ($topic)
                        <p class="mt-2 break-all text-sm text-slate-500">{{ \Illuminate\Support\Str::limit($content->body, 300) }}</p>
                        <a href="{{ route('forum.show', $topic) }}" class="mt-2 inline-block break-words text-xs font-semibold text-slate-900 hover:underline">{{ $topic->title }}</a>
                    @else
                        <p class="mt-2 text-sm text-slate-500">{{ __('ui.forum_content_removed') }}</p>
                    @endif
                    <div class="mt-4 flex flex-wrap gap-3">
                        @foreach (['resolved', 'dismissed'] as $status)
                            <form method="POST" action="{{ route('forum.reports.close', $report) }}">
                                @csrf
                                <input type="hidden" name="status" value="{{ $status }}">
                                <button class="btn-small">{{ __('ui.forum_report_'.$status) }}</button>
                            </form>
                        @endforeach
                    </div>
                </article>
            @empty
                <p class="empty-state text-slate-500">{{ __('ui.forum_no_reports') }}</p>
            @endforelse
        </div>
        <div class="mt-8">{{ $reports->links() }}</div>
    </section>
@endsection
