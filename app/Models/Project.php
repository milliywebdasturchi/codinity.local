<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Project extends Model
{
    use SoftDeletes;

    public const REQUIRED_ROLES = ['frontend', 'backend', 'designer', 'qa', 'devops', 'product'];

    protected $fillable = [
        'author_id',
        'title',
        'slug',
        'summary',
        'description',
        'goal',
        'expected_outcome',
        'difficulty',
        'type',
        'max_participants',
        'required_roles',
        'repository_url',
        'application_deadline',
        'status',
        'outcome',
        'final_repository_url',
    ];

    protected $casts = [
        'required_roles' => 'array',
        'application_deadline' => 'datetime',
    ];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function scopeDiscoverable(Builder $query): Builder
    {
        return $query->whereIn('status', ['open', 'in_progress', 'completed']);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function technologies(): BelongsToMany
    {
        return $this->belongsToMany(Technology::class, 'project_technologies');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(ProjectApplication::class);
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'project_members')
            ->withPivot(['role', 'joined_at', 'recognized_at'])
            ->withTimestamps();
    }

    public function isApplicationOpen(): bool
    {
        return $this->status === 'open'
            && ($this->application_deadline === null || $this->application_deadline->isFuture())
            && $this->members()->count() < $this->max_participants;
    }
}
