<?php

namespace App\Providers;

use App\Models\Challenge;
use App\Models\ForumTopic;
use App\Models\InterviewQuestion;
use App\Models\LearningMaterial;
use App\Models\Project;
use App\Policies\CatalogContentPolicy;
use App\Policies\ChallengePolicy;
use App\Policies\ForumTopicPolicy;
use App\Policies\ProjectPolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        Challenge::class => ChallengePolicy::class,
        ForumTopic::class => ForumTopicPolicy::class,
        LearningMaterial::class => CatalogContentPolicy::class,
        InterviewQuestion::class => CatalogContentPolicy::class,
        Project::class => ProjectPolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        Gate::define('admin', fn ($user) => $user->hasRole('administrator'));
        Gate::define('moderate-desk', fn ($user) => $user->hasRole('moderator') || $user->hasRole('administrator'));

        // Nobody can recognise their own participation.
        Gate::define('recognize-member', fn ($user, $project, $member) => $user->isNot($member)
            && ($project->author_id === $user->id || $user->hasRole('administrator') || $user->hasRole('moderator')));
    }
}
