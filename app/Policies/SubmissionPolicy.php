<?php

namespace App\Policies;

use App\Models\Submission;
use App\Models\User;

class SubmissionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('expert') || $user->can('reviewAny', Submission::class);
    }

    public function reviewAny(User $user): bool
    {
        return $user->hasRole('administrator') || $user->hasRole('moderator');
    }

    public function review(User $user, Submission $submission): bool
    {
        $participant = $submission->participant;
        $challenge = $participant->challenge;
        $hasReviewRole = $this->reviewAny($user)
            || ($user->hasRole('expert') && $challenge->author_id === $user->id);

        return $hasReviewRole
            && in_array($participant->status, ['submitted', 'in_review'], true)
            && ! $submission->review()->exists();
    }
}
