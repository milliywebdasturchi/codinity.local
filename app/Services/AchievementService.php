<?php

namespace App\Services;

use App\Models\Achievement;
use App\Models\ForumReply;
use App\Models\ForumTopic;
use App\Models\Project;
use App\Models\User;

class AchievementService
{
    /** Awards every earned achievement. Earned badges are never taken back. */
    public function sync(User $user): void
    {
        $metrics = [
            'accepted_challenges' => $user->challengeParticipations()->whereIn('status', ['accepted', 'completed'])->count(),
            // A solo project that its author marks as done does not count as team work.
            'completed_projects' => Project::where('status', 'completed')
                ->whereHas('members', fn ($query) => $query->where('users.id', $user->id))
                ->where('author_id', '!=', $user->id)
                ->count(),
            // Marking your own answer does not count either.
            'helpful_answers' => ForumTopic::where('author_id', '!=', $user->id)
                ->whereIn('helpful_reply_id', ForumReply::where('author_id', $user->id)->select('id'))
                ->count(),
        ];

        $earned = Achievement::all()
            ->filter(fn (Achievement $achievement) => ($metrics[$achievement->metric] ?? 0) >= $achievement->threshold)
            ->diff($user->achievements);

        foreach ($earned as $achievement) {
            $user->achievements()->syncWithoutDetaching([$achievement->id => ['awarded_at' => now()]]);
        }

        $user->unsetRelation('achievements');
    }
}
