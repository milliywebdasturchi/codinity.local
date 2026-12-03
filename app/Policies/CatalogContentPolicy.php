<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class CatalogContentPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->canManage($user);
    }

    public function create(User $user): bool
    {
        return $this->canManage($user);
    }

    public function update(User $user, Model $content): bool
    {
        return $user->hasRole('administrator')
            || ($user->hasRole('expert') && $content->author_id === $user->id);
    }

    private function canManage(User $user): bool
    {
        return $user->hasRole('expert') || $user->hasRole('administrator');
    }
}
