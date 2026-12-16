<?php

namespace App\Policies;

use App\Models\ForumTopic;
use App\Models\User;
use App\Services\XpService;

class ForumTopicPolicy
{
    public function moderate(User $user): bool
    {
        return $user->hasPermission('forum.moderate');
    }

    /** Opening a topic is reserved; everyone signed in may still reply. */
    public function create(User $user): bool
    {
        return $user->hasPremiumAccess()
            || $user->roles()->whereIn('slug', ['expert', 'moderator'])->exists()
            // Enough XP also unlocks topics (and nothing else).
            || app(XpService::class)->summary($user)['total'] >= config('codinity.forum_topic_min_xp');
    }

    public function update(User $user, ForumTopic $topic): bool
    {
        return $topic->author_id === $user->id && ! $topic->is_closed && ! $topic->is_hidden;
    }

    public function reply(User $user, ForumTopic $topic): bool
    {
        return ! $topic->is_closed && ! $topic->is_hidden;
    }

    public function markHelpful(User $user, ForumTopic $topic): bool
    {
        return $topic->author_id === $user->id && ! $topic->is_hidden;
    }
}
