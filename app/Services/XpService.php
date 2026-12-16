<?php

namespace App\Services;

use App\Models\ForumReply;
use App\Models\ForumTopic;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class XpService
{
    /**
     * XP is calculated from current data, so unmarking an answer or
     * removing spam takes the points back automatically.
     *
     * @return array{total: int, level: string, next: ?string, next_at: ?int, progress: int, counts: array<string, int>}
     */
    public function summary(User $user): array
    {
        $ownReplies = ForumReply::where('author_id', $user->id);
        $othersTopics = fn () => ForumTopic::where('author_id', '!=', $user->id)->where('is_hidden', false);

        $counts = [
            'challenge' => $user->challengeParticipations()->whereIn('status', ['accepted', 'completed'])->count(),
            'project' => DB::table('project_members')->where('user_id', $user->id)->whereNotNull('recognized_at')->count(),
            'answer' => $othersTopics()->whereIn('id', (clone $ownReplies)->select('topic_id'))->count(),
            'helpful' => $othersTopics()->whereIn('helpful_reply_id', (clone $ownReplies)->select('id'))->count(),
            // Read fresh: the model in memory may predate today's visit.
            'daily' => (int) User::whereKey($user->id)->value('active_days'),
        ];

        // XP earned from challenges that were later removed from the catalogue stays with the user.
        $legacy = (int) User::whereKey($user->id)->value('legacy_xp');
        $total = collect($counts)->map(fn (int $count, string $action) => $count * config('codinity.xp.'.$action))->sum() + $legacy;

        $levels = collect(config('codinity.xp_levels'));
        $level = $levels->filter(fn (int $from) => $total >= $from)->keys()->last();
        $nextAt = $levels->first(fn (int $from) => $from > $total);

        return [
            'total' => $total,
            'level' => $level,
            'next' => $nextAt === null ? null : $levels->search($nextAt),
            'next_at' => $nextAt,
            'progress' => $nextAt === null ? 100 : (int) floor(($total - $levels[$level]) * 100 / ($nextAt - $levels[$level])),
            'counts' => $counts,
        ];
    }
}
