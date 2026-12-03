<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\ProjectApplication;
use App\Models\Technology;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_can_publish_a_project_and_it_is_filterable_in_the_catalog(): void
    {
        $author = User::factory()->create();
        $technology = Technology::create([
            'name' => 'Laravel',
            'slug' => 'laravel',
            'category' => 'framework',
        ]);

        $this->actingAs($author)
            ->get(route('projects.create'))
            ->assertOk()
            ->assertSee(__('ui.create_project'));

        $this->actingAs($author)
            ->post(route('projects.store'), [
                'title' => 'Community task board',
                'slug' => 'community-task-board',
                'summary' => 'Build a task board for local communities.',
                'description' => 'Implement the board and its member workflows.',
                'goal' => 'Help small teams coordinate their work.',
                'expected_outcome' => 'A responsive web application.',
                'difficulty' => 'junior',
                'type' => 'team',
                'max_participants' => 3,
                'required_roles' => ['backend', 'frontend'],
                'technology_ids' => [$technology->id],
                'repository_url' => 'https://github.com/codinity/task-board',
            ])
            ->assertRedirect(route('projects.show', 'community-task-board'));

        $project = Project::where('slug', 'community-task-board')->firstOrFail();
        $this->assertSame('open', $project->status);
        $this->assertSame($author->id, $project->author_id);
        $this->assertSame(['backend', 'frontend'], $project->required_roles);

        $this->get(route('projects.index', ['technology' => 'laravel', 'type' => 'team']))
            ->assertOk()
            ->assertSee($project->title);
        $this->get(route('projects.show', $project))
            ->assertOk()
            ->assertSee($project->goal)
            ->assertSee(__('ui.project_role_backend'));
    }

    public function test_project_owner_can_accept_application_and_capacity_closes_the_project(): void
    {
        $owner = User::factory()->create();
        $project = $this->createProject($owner, ['max_participants' => 1]);
        $applicant = User::factory()->create();

        $this->actingAs($owner)
            ->post(route('projects.applications.store', $project), [])
            ->assertForbidden();

        $this->actingAs($applicant)
            ->get(route('projects.show', $project))
            ->assertOk()
            ->assertSee(__('ui.apply_to_project'));

        $this->post(route('projects.applications.store', $project), [
            'requested_role' => 'backend',
            'message' => 'I can help with the API.',
        ])->assertRedirect(route('projects.show', $project));

        $application = ProjectApplication::where('project_id', $project->id)->firstOrFail();
        $this->assertSame('pending', $application->status);

        $this->actingAs($owner)
            ->get(route('projects.show', $project))
            ->assertOk()
            ->assertSee('I can help with the API.')
            ->assertSee(__('ui.accept_application'));

        $this->post(route('projects.applications.accept', [$project, $application]))
            ->assertRedirect();

        $this->assertDatabaseHas('project_applications', [
            'id' => $application->id,
            'status' => 'accepted',
        ]);
        $this->assertDatabaseHas('project_members', [
            'project_id' => $project->id,
            'user_id' => $applicant->id,
            'role' => 'backend',
        ]);
        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'status' => 'in_progress',
        ]);
        $this->assertSame('new_project_application', $owner->notifications()->firstOrFail()->data['event']);

        $this->actingAs($applicant)
            ->get(route('projects.show', $project))
            ->assertOk()
            ->assertSee(__('ui.application_status_accepted'))
            ->assertSee(__('ui.project_role_backend'))
            ->assertDontSee(__('ui.apply_to_project'));

        $this->get(route('notifications.index'))
            ->assertOk()
            ->assertSee(__('ui.notification_project_application_accepted', ['project' => $project->title]));
        $notification = $applicant->unreadNotifications()->firstOrFail();

        $this->actingAs($owner)
            ->post(route('notifications.read', $notification->id))
            ->assertNotFound();

        $this->actingAs($applicant)
            ->post(route('notifications.read', $notification->id))
            ->assertRedirect(route('notifications.index'));

        $this->assertNotNull($notification->fresh()->read_at);

        $this->actingAs($owner)
            ->post(route('notifications.read-all'))
            ->assertRedirect(route('notifications.index'));
        $this->assertSame(0, $owner->unreadNotifications()->count());
    }

    public function test_owner_can_publish_project_outcome_then_archive_it(): void
    {
        $owner = User::factory()->create();
        $project = $this->createProject($owner);

        $this->actingAs($owner)
            ->post(route('projects.complete', $project), [
                'outcome' => 'The portfolio is live.',
                'final_repository_url' => 'https://github.com/codinity/portfolio',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'status' => 'completed',
            'outcome' => 'The portfolio is live.',
        ]);
        $this->get(route('projects.index', ['status' => 'completed']))
            ->assertOk()
            ->assertSee($project->title);

        $this->post(route('projects.archive', $project))->assertRedirect();
        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'status' => 'archived',
        ]);
        $this->actingAs(User::factory()->create())
            ->get(route('projects.show', $project))
            ->assertNotFound();
    }

    public function test_only_project_owner_can_review_applications_and_rejected_applicant_cannot_reapply(): void
    {
        $owner = User::factory()->create();
        $project = $this->createProject($owner);
        $applicant = User::factory()->create();
        $otherUser = User::factory()->create();

        $this->actingAs($applicant)
            ->post(route('projects.applications.store', $project), [
                'requested_role' => 'designer',
                'message' => 'I would like to design the interface.',
            ])
            ->assertRedirect();
        $application = ProjectApplication::firstOrFail();

        $this->actingAs($otherUser)
            ->post(route('projects.applications.reject', [$project, $application]))
            ->assertForbidden();

        $this->actingAs($owner)
            ->post(route('projects.applications.reject', [$project, $application]))
            ->assertRedirect();

        $this->assertDatabaseHas('project_applications', [
            'id' => $application->id,
            'status' => 'rejected',
        ]);
        $this->assertSame(
            'project_application_rejected',
            $applicant->notifications()->firstOrFail()->data['event']
        );

        $this->actingAs($applicant)
            ->post(route('projects.applications.store', $project), [
                'requested_role' => 'designer',
            ])
            ->assertForbidden();
    }

    private function createProject(User $author, array $overrides = []): Project
    {
        $technology = Technology::firstOrCreate(
            ['slug' => 'php'],
            ['name' => 'PHP', 'category' => 'language']
        );
        $project = Project::create(array_merge([
            'author_id' => $author->id,
            'title' => 'Portfolio redesign',
            'slug' => 'portfolio-redesign',
            'summary' => 'Create a polished developer portfolio.',
            'description' => 'Design and build the project as a small team.',
            'goal' => 'Help developers present their work.',
            'expected_outcome' => 'A public portfolio site.',
            'difficulty' => 'beginner',
            'type' => 'team',
            'max_participants' => 3,
            'required_roles' => ['backend', 'designer'],
            'status' => 'open',
        ], $overrides));
        $project->technologies()->attach($technology);

        return $project;
    }
}
