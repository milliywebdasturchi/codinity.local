<?php

namespace App\Providers;

use App\Models\Challenge;
use App\Models\InterviewQuestion;
use App\Models\LearningMaterial;
use App\Models\Project;
use App\Models\Submission;
use App\Policies\CatalogContentPolicy;
use App\Policies\ChallengePolicy;
use App\Policies\ProjectPolicy;
use App\Policies\SubmissionPolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        Challenge::class => ChallengePolicy::class,
        LearningMaterial::class => CatalogContentPolicy::class,
        InterviewQuestion::class => CatalogContentPolicy::class,
        Project::class => ProjectPolicy::class,
        Submission::class => SubmissionPolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        //
    }
}
