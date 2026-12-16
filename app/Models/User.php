<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements HasLocalePreference, MustVerifyEmail
{
    public const EMAIL_CATEGORIES = ['submissions', 'projects', 'forum'];

    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'first_name',
        'last_name',
        'username',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'blocked_at' => 'datetime',
        'email_preferences' => 'array',
    ];

    public function profile(): HasOne
    {
        return $this->hasOne(Profile::class);
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class);
    }

    public function technologies(): BelongsToMany
    {
        return $this->belongsToMany(Technology::class, 'user_technologies');
    }

    public function challengeParticipations(): HasMany
    {
        return $this->hasMany(ChallengeParticipant::class);
    }

    public function projectsOwned(): HasMany
    {
        return $this->hasMany(Project::class, 'author_id');
    }

    public function projectApplications(): HasMany
    {
        return $this->hasMany(ProjectApplication::class);
    }

    public function bookmarks(): HasMany
    {
        return $this->hasMany(Bookmark::class);
    }

    public function projects(): BelongsToMany
    {
        return $this->belongsToMany(Project::class, 'project_members')
            ->withPivot(['role', 'joined_at'])
            ->withTimestamps();
    }

    public function hasRole(string $slug): bool
    {
        return $this->roles()->where('slug', $slug)->exists();
    }

    /** Administrators and moderators run the platform; they get their own workspace and no developer profile. */
    public function isStaff(): bool
    {
        return $this->roles()->whereIn('slug', ['administrator', 'moderator'])->exists();
    }

    public function homeRoute(): string
    {
        return match (true) {
            $this->hasRole('administrator') => route('admin.dashboard'),
            $this->hasRole('moderator') => route('moderation.dashboard'),
            default => route('challenges.index'),
        };
    }

    public function preferredLocale(): ?string
    {
        return $this->locale;
    }

    public function wantsEmail(string $category): bool
    {
        return $this->email_verified_at !== null
            && $this->blocked_at === null
            && ($this->email_preferences === null || in_array($category, $this->email_preferences, true));
    }

    public function achievements(): BelongsToMany
    {
        return $this->belongsToMany(Achievement::class, 'user_achievements')->withPivot('awarded_at');
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class)->latest('issued_on');
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function activeSubscription(): ?Subscription
    {
        return $this->subscriptions()->active()->with('plan')->latest('id')->first();
    }

    public function currentPlan(): ?Plan
    {
        return $this->activeSubscription()?->plan ?? Plan::where('slug', Plan::FREE)->first();
    }

    public function hasPermission(string $permission): bool
    {
        return $this->roles()->get()->contains(fn (Role $role) => $role->slug === 'administrator'
            || in_array($permission, $role->effectivePermissions(), true));
    }

    public function hasPremiumRole(): bool
    {
        return $this->roles()
            ->whereIn('slug', ['premium_member', 'administrator'])
            ->exists();
    }

    public function hasPremiumAccess(): bool
    {
        return $this->hasPremiumRole()
            || $this->subscriptions()->active()->whereRelation('plan', 'grants_premium', true)->exists();
    }

    public function reachedActiveChallengeLimit(): bool
    {
        $limit = $this->hasPremiumRole() ? null : $this->currentPlan()?->active_challenge_limit;

        return $limit !== null && $this->challengeParticipations()
            ->whereIn('status', ['in_progress', 'submitted', 'in_review', 'revision_requested'])
            ->count() >= $limit;
    }
}
