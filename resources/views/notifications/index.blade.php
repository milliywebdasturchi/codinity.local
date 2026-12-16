@extends('layouts.app')

@section('title', __('ui.notifications_title'))

@section('content')
    <section class="container-page py-8">
        <x-page-hero tone="sky" glyph="!" :eyebrow="__('ui.notifications_title')" :title="__('ui.notifications_intro')" class="mb-6">
            @if ($unreadCount > 0)
                <form action="{{ route('notifications.read-all') }}" method="POST">
                    @csrf
                    <button class="btn-small" type="submit">
                        {{ __('ui.mark_all_notifications_read') }}
                    </button>
                </form>
            @endif
        </x-page-hero>

        @forelse ($notifications as $notification)
            @php
                $data = $notification->data;
                $event = $data['event'] ?? '';
                $message = match ($event) {
                    'new_project_application' => __('ui.notification_new_project_application', ['project' => $data['project_title'] ?? '']),
                    'project_application_accepted' => __('ui.notification_project_application_accepted', ['project' => $data['project_title'] ?? '']),
                    'project_application_rejected' => __('ui.notification_project_application_rejected', ['project' => $data['project_title'] ?? '']),
                    'forum_reply' => __('ui.notification_forum_reply', ['topic' => $data['topic_title'] ?? '']),
                    'submission_review' => __('ui.notification_submission_review', [
                        'challenge' => $data['challenge_title'] ?? '',
                        'decision' => __('ui.participant_status_' . (in_array($data['decision'] ?? '', ['accepted', 'rejected', 'revision_requested'], true) ? $data['decision'] : 'submitted')),
                        'score' => $data['score'] ?? 0,
                    ]),
                    default => __('ui.notification_unavailable'),
                };
            @endphp
            <article class="mx-auto mb-3 max-w-4xl rounded-xl border {{ $notification->read_at ? 'border-stone-200 bg-white' : 'border-stone-300 bg-[#fbf8f3]' }} p-5">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="min-w-0">
                        @if (! empty($data['url']))
                            <a class="font-semibold text-slate-900 hover:text-slate-900" href="{{ $data['url'] }}">{{ $message }}</a>
                        @else
                            <p class="font-semibold text-slate-900">{{ $message }}</p>
                        @endif
                        <p class="mt-2 font-mono text-xs text-stone-500">{{ $notification->created_at->format('d.m.Y H:i') }}</p>
                    </div>
                    <div class="flex shrink-0 items-center gap-3">
                        <span class="chip font-mono {{ $notification->read_at ? '' : 'border-amber-200 bg-amber-50 text-amber-700' }}">
                            {{ $notification->read_at ? __('ui.notification_read') : __('ui.notification_unread') }}
                        </span>
                        @if (! $notification->read_at)
                            <form action="{{ route('notifications.read', $notification->id) }}" method="POST">
                                @csrf
                                <button class="btn-small" type="submit">
                                    {{ __('ui.mark_notification_read') }}
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            </article>
        @empty
            <div class="empty-state mx-auto max-w-4xl">
                <p class="font-semibold text-slate-900">{{ __('ui.notifications_empty') }}</p>
            </div>
        @endforelse

        <div class="mt-6">{{ $notifications->links() }}</div>
    </section>
@endsection
