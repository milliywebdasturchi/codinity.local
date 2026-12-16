<?php

namespace App\Http\Controllers;

use App\Http\Requests\ForumTopicRequest;
use App\Models\ForumCategory;
use App\Models\ForumReply;
use App\Models\ForumTopic;
use App\Notifications\ForumReplyNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ForumController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'exists:forum_categories,slug'],
            'sort' => ['nullable', 'in:active,newest,unanswered'],
        ]);

        $query = ForumTopic::query()
            ->where('is_hidden', false)
            ->whereHas('category', fn ($query) => $query->where('is_active', true))
            ->with(['category', 'author'])
            ->withCount('replies');

        if (! empty($filters['q'])) {
            $query->where(function ($query) use ($filters) {
                $query->where('title', 'like', '%'.$filters['q'].'%')
                    ->orWhere('body', 'like', '%'.$filters['q'].'%')
                    ->orWhereJsonContains('tags', $filters['q']);
            });
        }

        if (! empty($filters['category'])) {
            $query->whereHas('category', fn ($query) => $query->where('slug', $filters['category']));
        }

        $sort = $filters['sort'] ?? 'active';
        if ($sort === 'unanswered') {
            $query->doesntHave('replies');
        }

        return view('forum.index', [
            'topics' => $query->orderByDesc($sort === 'newest' ? 'created_at' : 'last_activity_at')
                ->orderByDesc('id')->paginate(15)->withQueryString(),
            'categories' => $this->categories(),
            'filters' => $filters,
        ]);
    }

    public function show(Request $request, ForumTopic $topic): View
    {
        $user = $request->user();
        abort_if($topic->is_hidden && ! $user?->can('moderate', ForumTopic::class), 404);

        $topic->load(['category', 'author']);

        return view('forum.show', [
            'topic' => $topic,
            'replies' => $topic->replies()->with(['author', 'comments.author'])
                ->orderByRaw('case when id = ? then 0 else 1 end', [$topic->helpful_reply_id ?? 0])
                ->oldest('id')
                ->paginate(20),
            'isFollowing' => $user !== null && $topic->followers()->whereKey($user->id)->exists(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', ForumTopic::class);

        return view('forum.form', ['topic' => new ForumTopic, 'categories' => $this->categories()]);
    }

    public function store(ForumTopicRequest $request): RedirectResponse
    {
        $this->authorize('create', ForumTopic::class);
        $data = $request->validated();
        $data['tags'] = $data['tags'] ?? [];

        $topic = ForumTopic::create($data + [
            'author_id' => $request->user()->id,
            // The random suffix keeps slugs unique and never collides with /community/create.
            'slug' => (Str::slug(Str::limit($data['title'], 80, '')) ?: 'topic').'-'.Str::lower(Str::random(6)),
            'last_activity_at' => now(),
        ]);
        $topic->followers()->attach($request->user()->id);

        return redirect()->route('forum.show', $topic)->with('status', __('ui.forum_topic_created'));
    }

    public function edit(ForumTopic $topic): View
    {
        $this->authorize('update', $topic);

        return view('forum.form', ['topic' => $topic, 'categories' => $this->categories()]);
    }

    public function update(ForumTopicRequest $request, ForumTopic $topic): RedirectResponse
    {
        $this->authorize('update', $topic);
        $data = $request->validated();
        $data['tags'] = $data['tags'] ?? [];
        $topic->update($data);

        return redirect()->route('forum.show', $topic)->with('status', __('ui.forum_topic_updated'));
    }

    public function reply(Request $request, ForumTopic $topic): RedirectResponse
    {
        $this->authorize('reply', $topic);
        $data = $request->validate(['body' => ['required', 'string', 'min:2', 'max:10000']]);

        $topic->replies()->create($data + ['author_id' => $request->user()->id]);
        $topic->update(['last_activity_at' => now()]);

        $recipients = $topic->followers()->get()
            ->push($topic->author)
            ->unique('id')
            ->reject(fn ($user) => $user->id === $request->user()->id);
        Notification::send($recipients, new ForumReplyNotification($topic));

        return redirect()->route('forum.show', $topic)->with('status', __('ui.forum_reply_added'));
    }

    public function comment(Request $request, ForumReply $reply): RedirectResponse
    {
        $this->authorize('reply', $reply->topic);
        $data = $request->validate(['comment' => ['required', 'string', 'min:2', 'max:1000']]);

        $reply->comments()->create(['body' => $data['comment'], 'author_id' => $request->user()->id]);
        $reply->topic->update(['last_activity_at' => now()]);

        return back()->with('status', __('ui.forum_comment_added'));
    }

    public function helpful(ForumReply $reply): RedirectResponse
    {
        $topic = $reply->topic;
        $this->authorize('markHelpful', $topic);
        $topic->update(['helpful_reply_id' => $topic->helpful_reply_id === $reply->id ? null : $reply->id]);

        app(\App\Services\AchievementService::class)->sync($reply->author);

        return back()->with('status', __('ui.forum_helpful_updated'));
    }

    public function follow(Request $request, ForumTopic $topic): RedirectResponse
    {
        abort_if($topic->is_hidden, 404);
        $topic->followers()->toggle($request->user()->id);

        return back()->with('status', __('ui.forum_follow_updated'));
    }

    private function categories()
    {
        return ForumCategory::where('is_active', true)->orderBy('id')->get();
    }
}
