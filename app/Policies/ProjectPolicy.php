<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;

class ProjectPolicy
{
    public function create(User $user): bool
    {
        return true;
    }

    public function viewManagement(User $user, Project $project): bool
    {
        return $user->hasRole('administrator') || $project->author_id === $user->id;
    }

    public function update(User $user, Project $project): bool
    {
        return ($user->hasRole('administrator') || $project->author_id === $user->id)
            && in_array($project->status, ['open', 'in_progress'], true);
    }

    public function manageApplications(User $user, Project $project): bool
    {
        return $user->hasRole('administrator') || $project->author_id === $user->id;
    }

    public function apply(User $user, Project $project): bool
    {
        return $project->author_id !== $user->id
            && $project->isApplicationOpen()
            && ! $project->applications()->where('user_id', $user->id)->exists()
            && ! $project->members()->where('users.id', $user->id)->exists();
    }
}
