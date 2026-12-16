<?php

namespace App\Services;

use App\Models\Challenge;
use App\Models\ChallengeParticipant;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ParticipationService
{
    /**
     * Returns the user's participation in the challenge, creating it on first use.
     * Returns null when the plan's active-challenge limit stops a new participation.
     */
    public function enroll(User $user, Challenge $challenge): ?ChallengeParticipant
    {
        return DB::transaction(function () use ($user, $challenge) {
            // Lock the user so parallel requests cannot slip past the plan limit.
            $locked = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $existing = $locked->challengeParticipations()->where('challenge_id', $challenge->id)->first();

            if ($existing !== null) {
                return $existing;
            }

            if ($locked->reachedActiveChallengeLimit()) {
                return null;
            }

            ChallengeParticipant::query()->insertOrIgnore([
                'challenge_id' => $challenge->id,
                'user_id' => $user->id,
                'status' => 'in_progress',
                'started_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return $locked->challengeParticipations()->where('challenge_id', $challenge->id)->first();
        });
    }
}
