<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Challenge extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'category_id',
        'author_id',
        'title',
        'slug',
        'summary',
        'instructions',
        'evaluation_criteria',
        'difficulty',
        'estimated_hours',
        'format',
        'status',
        'is_premium',
        'time_limit_ms',
        'memory_limit_kb',
        'starts_at',
        'ends_at',
        'published_at',
        'resources',
        'reviewed_by',
        'reviewed_at',
        'review_notes',
    ];

    protected $casts = [
        'is_premium' => 'boolean',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'published_at' => 'datetime',
        'reviewed_at' => 'datetime',
        'resources' => 'array',
    ];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function scopeCurrentlyPublished(Builder $query): Builder
    {
        return $query
            ->where('status', 'published')
            ->where(function (Builder $query) {
                $query->whereNull('starts_at')->orWhere('starts_at', '<=', now());
            })
            ->where(function (Builder $query) {
                $query->whereNull('ends_at')->orWhere('ends_at', '>=', now());
            });
    }

    public function isAccessibleTo(?User $user): bool
    {
        return ! $this->is_premium || ($user !== null && $user->hasPremiumAccess());
    }

    public function evaluationCriteriaItems(): array
    {
        return array_values(array_filter(
            array_map('trim', preg_split('/\R/u', $this->evaluation_criteria ?? '') ?: []),
            fn ($criterion) => $criterion !== ''
        ));
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ChallengeCategory::class, 'category_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function technologies(): BelongsToMany
    {
        return $this->belongsToMany(Technology::class, 'challenge_technologies');
    }

    public function participants(): HasMany
    {
        return $this->hasMany(ChallengeParticipant::class);
    }

    public function languages(): HasMany
    {
        return $this->hasMany(ChallengeLanguage::class)->orderBy('id');
    }

    public function tests(): HasMany
    {
        return $this->hasMany(ChallengeTest::class)->orderBy('position')->orderBy('id');
    }

    public function sampleTests(): HasMany
    {
        return $this->tests()->where('is_sample', true);
    }
}
