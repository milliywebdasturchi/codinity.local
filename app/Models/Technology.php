<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Technology extends Model
{
    public const CATEGORIES = ['language', 'framework', 'database', 'devops', 'tools'];

    protected $fillable = ['name', 'slug', 'category'];

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_technologies');
    }

    public function challenges(): BelongsToMany
    {
        return $this->belongsToMany(Challenge::class, 'challenge_technologies');
    }

    public function projects(): BelongsToMany
    {
        return $this->belongsToMany(Project::class, 'project_technologies');
    }
}
