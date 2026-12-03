@extends('layouts.app')

@section('title', __('ui.notifications_title'))

@section('content')
    <section class="mx-auto max-w-4xl px-5 py-12 lg:px-8">
        <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-sm font-bold uppercase tracking-[0.2em] text-blue-300">{{ __('ui.notifications_title') }}</p>
                <h1 class="mt-2 text-3xl font-black text-white">{{ __('ui.notifications_intro') }}</h1>
            </div>
            @if ($unreadCount > 0)
                <form action="{{ route('notifications.read-all') }}" method="POST">
                    @csrf
                    <button class="rounded-lg border border-white/10 px-4 py-2 text-sm font-semibold text-slate-200 transition hover:border-blue-400/50 hover:text-white" type="submit">
                        {{ __('ui.mark_all_notifications_read') }}
                    </button>
                </form>
            @endif
        </div>

        @forelse ($notifications as $notification)
            @php
                $data = $notification->data;
                $event = $data['event'] ?? '';
                $message = match ($event) {
                    'new_project_application' => __('ui.notification_new_project_application', ['project' => $data['project_title'] ?? '']),
                    'project_application_accepted' => __('ui.notification_project_application_accepted', ['project' => $data['project_title'] ?? '']),
                    'project_application_rejected' => __('ui.notification_project_application_rejected', ['project' => $data['project_title'] ?? '']),
                    'submission_review' => __('ui.notification_submission_review', [
                        'challenge' => $data['challenge_title'] ?? '',
                        'decision' => __('ui.participant_status_' . (in_array($data['decision'] ?? '', ['accepted', 'rejected', 'revision_requested'], true) ? $data['decision'] : 'submitted')),
                        'score' => $data['score'] ?? 0,
                    ]),
                    default => __('ui.notification_unavailable'),
                };
            @endphp
            <article class="mb-3 rounded-2xl border {{ $notification->read_at ? 'border-white/10 bg-white/[0.03]' : 'border-blue-400/30 bg-blue-400/[0.07]' }} p-5">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="min-w-0">
                        @if (! empty($data['url']))
                            <a class="font-semibold text-white hover:text-blue-200" href="{{ $data['url'] }}">{{ $message }}</a>
                        @else
                            <p class="font-semibold text-white">{{ $message }}</p>
                        @endif
                        <p class="mt-2 text-xs text-slate-400">{{ $notification->created_at->format('Y-m-d H:i') }}</p>
                    </div>
                    <div class="flex shrink-0 items-center gap-3">
                        <span class="text-xs font-semibold {{ $notification->read_at ? 'text-slate-500' : 'text-blue-200' }}">
                            {{ $notification->read_at ? __('ui.notification_read') : __('ui.notification_unread') }}
                        </span>
                        @if (! $notification->read_at)
                            <form action="{{ route('notifications.read', $notification->id) }}" method="POST">
                                @csrf
                                <button class="rounded-lg border border-white/10 px-3 py-2 text-xs font-semibold text-slate-200 hover:text-white" type="submit">
                                    {{ __('ui.mark_notification_read') }}
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            </article>
        @empty
            <div class="rounded-2xl border border-white/10 bg-white/[0.03] p-8 text-center">
                <p class="font-semibold text-white">{{ __('ui.notifications_empty') }}</p>
            </div>
        @endforelse

        <div class="mt-6">{{ $notifications->links() }}</div>
    </section>
@endsection
