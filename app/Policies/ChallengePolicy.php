<?php

namespace App\Policies;

use App\Models\Challenge;
use App\Models\User;

class ChallengePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('expert') || $user->can('reviewAny', Challenge::class);
    }

    public function reviewAny(User $user): bool
    {
        return $user->hasRole('administrator') || $user->hasRole('moderator');
    }

    public function create(User $user): bool
    {
        return $user->hasRole('expert') || $user->hasRole('administrator');
    }

    public function viewManagement(User $user, Challenge $challenge): bool
    {
        return $this->reviewAny($user) || $challenge->author_id === $user->id;
    }

    public function update(User $user, Challenge $challenge): bool
    {
        return $user->hasRole('administrator')
            || ($user->hasRole('expert') && $challenge->author_id === $user->id && $challenge->status === 'draft');
    }

    public function submitForReview(User $user, Challenge $challenge): bool
    {
        $isAuthor = $challenge->author_id === $user->id && $user->hasRole('expert');
        $isAdministrator = $user->hasRole('administrator');

        return ($isAuthor || $isAdministrator) && $challenge->status === 'draft';
    }

    public function review(User $user, Challenge $challenge): bool
    {
        return $this->reviewAny($user);
    }

    public function archive(User $user, Challenge $challenge): bool
    {
        return $this->reviewAny($user);
    }
}
