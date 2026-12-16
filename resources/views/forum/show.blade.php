@extends('layouts.app')

@section('title', $topic->title)

@section('content')
    @php($verified = auth()->user()?->hasVerifiedEmail() ?? false)
    @php($button = 'btn-small')
    @php($initial = fn ($user) => mb_strtoupper(mb_substr($user->username ?: $user->name, 0, 1)))
    <section class="container-page py-8">
        <div class="mx-auto max-w-4xl">
            <a href="{{ route('forum.index') }}" class="inline-flex items-center gap-1 text-sm font-medium text-slate-600 hover:text-slate-900"><span aria-hidden="true">←</span> {{ __('ui.forum_title') }}</a>
            <div class="mt-4">@include('auth.partials.form-errors')</div>

            <article class="mt-2 overflow-hidden rounded-2xl border border-stone-200 bg-white">
                <div class="border-b border-stone-200 bg-[#fbf8f3] px-6 py-6 sm:px-8">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="chip border-stone-200 bg-white">{{ $topic->category->localizedName() }}</span>
                        @if ($topic->is_closed)
                            <span class="chip border-stone-200 bg-white font-mono">{{ __('ui.forum_closed') }}</span>
                        @endif
                        @if ($topic->is_hidden)
                            <span class="chip chip-danger">{{ __('ui.forum_hidden') }}</span>
                        @endif
                    </div>
                    <h1 class="mt-3 break-words text-2xl font-semibold leading-tight text-slate-900 sm:text-3xl">{{ $topic->title }}</h1>
                    <p class="mt-3 flex items-center gap-2 text-sm text-slate-600">
                        <span class="flex h-7 w-7 items-center justify-center rounded-full border border-stone-200 bg-white font-mono text-xs font-semibold text-stone-950">{{ $initial($topic->author) }}</span>
                        <span class="font-semibold text-slate-800">{{ $topic->author->username ?: $topic->author->name }}</span>
                        · {{ $topic->created_at->format('d.m.Y H:i') }}
                    </p>
                </div>
                <div class="px-6 py-6 sm:px-8">
                    <div class="prose-text">{{ $topic->body }}</div>
                    @if ($topic->tags)
                        <div class="mt-5 flex flex-wrap gap-1.5">
                            @foreach ($topic->tags as $tag)
                                <span class="tag">#{{ $tag }}</span>
                            @endforeach
                        </div>
                    @endif

                    @if ($verified)
                        <div class="mt-6 flex flex-wrap items-center gap-2 border-t border-dashed border-slate-200 pt-4">
                            @unless ($topic->is_hidden)
                                <form method="POST" action="{{ route('forum.follow', $topic) }}">
                                    @csrf
                                    <button class="{{ $button }}">{{ $isFollowing ? __('ui.forum_unfollow') : __('ui.forum_follow') }}</button>
                                </form>
                            @endunless
                            @can('update', $topic)
                                <a href="{{ route('forum.edit', $topic) }}" class="{{ $button }}">{{ __('ui.forum_edit_topic') }}</a>
                            @endcan
                            @can('moderate', \App\Models\ForumTopic::class)
                                <form method="POST" action="{{ route('forum.toggle-closed', $topic) }}">
                                    @csrf
                                    <button class="{{ $button }}">{{ $topic->is_closed ? __('ui.forum_reopen') : __('ui.forum_close') }}</button>
                                </form>
                                <form method="POST" action="{{ route('forum.toggle-hidden', $topic) }}">
                                    @csrf
                                    <button class="{{ $button }}">{{ $topic->is_hidden ? __('ui.forum_restore') : __('ui.forum_hide') }}</button>
                                </form>
                                <form method="POST" action="{{ route('forum.destroy', $topic) }}" onsubmit="return confirm(@js(__('ui.forum_delete_confirm')))">
                                    @csrf
                                    @method('DELETE')
                                    <button class="{{ $button }} text-red-700">{{ __('ui.forum_delete') }}</button>
                                </form>
                            @endcan
                            @unless ($topic->is_hidden)
                                @include('forum.partials.report', ['action' => route('forum.report', $topic)])
                            @endunless
                        </div>
                    @endif
                </div>
            </article>

            <h2 class="mt-10 section-title">{{ __('ui.forum_replies_count', ['count' => $replies->total()]) }}</h2>
            <div class="mt-4 space-y-4">
                @foreach ($replies as $reply)
                    @php($helpful = $topic->helpful_reply_id === $reply->id)
                    <article @class(['flex gap-3 rounded-xl border p-5 sm:gap-4', 'border-emerald-200 bg-emerald-50/60' => $helpful, 'border-slate-200 bg-white' => ! $helpful])>
                        <span @class(['flex h-9 w-9 shrink-0 items-center justify-center rounded-full font-mono text-sm font-semibold', 'border border-emerald-200 bg-white text-emerald-700' => $helpful, 'bg-slate-100 text-slate-600' => ! $helpful])>{{ $initial($reply->author) }}</span>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-sm font-semibold text-slate-800">{{ $reply->author->username ?: $reply->author->name }}</span>
                                <span class="text-xs text-slate-500">{{ $reply->created_at->format('d.m.Y H:i') }}</span>
                                @if ($helpful)
                                    <span class="chip border border-emerald-200 bg-emerald-50 font-mono text-emerald-700">✓ {{ __('ui.forum_helpful') }}</span>
                                @endif
                            </div>
                            <div class="prose-text mt-2 text-sm">{{ $reply->body }}</div>

                            @if ($reply->comments->isNotEmpty())
                                <ul class="mt-4 space-y-2 rounded-lg border border-stone-200 bg-stone-50 p-3">
                                    @foreach ($reply->comments as $comment)
                                        <li class="break-words text-xs leading-5 text-slate-600">
                                            <span class="font-semibold text-slate-800">{{ $comment->author->username ?: $comment->author->name }}:</span>
                                            {{ $comment->body }}
                                        </li>
                                    @endforeach
                                </ul>
                            @endif

                            @if ($verified && ! $topic->is_hidden)
                                <div class="mt-4 flex flex-wrap items-center gap-2">
                                    @can('markHelpful', $topic)
                                        <form method="POST" action="{{ route('forum.replies.helpful', $reply) }}">
                                            @csrf
                                            <button class="{{ $button }}">{{ $helpful ? __('ui.forum_unmark_helpful') : '✓ '.__('ui.forum_mark_helpful') }}</button>
                                        </form>
                                    @endcan
                                    @can('moderate', \App\Models\ForumTopic::class)
                                        <form method="POST" action="{{ route('forum.replies.destroy', $reply) }}" onsubmit="return confirm(@js(__('ui.forum_delete_confirm')))">
                                            @csrf
                                            @method('DELETE')
                                            <button class="{{ $button }} text-red-700">{{ __('ui.forum_delete') }}</button>
                                        </form>
                                    @endcan
                                    @include('forum.partials.report', ['action' => route('forum.replies.report', $reply)])
                                </div>
                                @can('reply', $topic)
                                    <form method="POST" action="{{ route('forum.replies.comment', $reply) }}" class="mt-3 flex gap-2">
                                        @csrf
                                        <input type="text" name="comment" required minlength="2" maxlength="1000" aria-label="{{ __('ui.forum_comment') }}" placeholder="{{ __('ui.forum_comment') }}" class="field min-w-0 flex-1 rounded-full">
                                        <button class="{{ $button }}">{{ __('ui.forum_send') }}</button>
                                    </form>
                                @endcan
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
            <div class="mt-6">{{ $replies->links() }}</div>

            @if ($topic->is_closed)
                <p class="empty-state mt-8 py-6 text-sm text-slate-500">{{ __('ui.forum_closed_help') }}</p>
            @elseif ($verified && ! $topic->is_hidden)
                <form method="POST" action="{{ route('forum.reply', $topic) }}" class="card mt-8 space-y-4">
                    @csrf
                    <label class="label">{{ __('ui.forum_your_reply') }}
                        <textarea name="body" rows="5" required minlength="2" maxlength="10000" class="form-input mt-2 text-sm">{{ old('body') }}</textarea>
                    </label>
                    <div class="flex justify-end">
                        <button type="submit" class="btn-primary">{{ __('ui.forum_send') }} <span aria-hidden="true">→</span></button>
                    </div>
                </form>
            @elseif (! $verified)
                <a href="{{ auth()->check() ? route('verification.notice') : route('login') }}" class="btn-secondary mt-8">{{ __('ui.forum_login_to_reply') }}</a>
            @endif
        </div>
    </section>
@endsection
