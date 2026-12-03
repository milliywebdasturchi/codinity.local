<?php

namespace Tests\Feature;

use App\Models\Challenge;
use App\Models\ChallengeCategory;
use App\Models\ChallengeParticipant;
use App\Models\Role;
use App\Models\Technology;
use App\Models\User;
use Database\Seeders\ChallengeCategorySeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\TechnologySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChallengeTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_filters_published_challenges_and_excludes_drafts(): void
    {
        $matching = $this->createChallenge([
            'slug' => 'laravel-api',
            'title' => 'Laravel API challenge',
            'difficulty' => 'junior',
        ]);
        $this->createChallenge([
            'slug' => 'database-design',
            'title' => 'Database design challenge',
            'difficulty' => 'middle',
        ]);
        $this->createChallenge([
            'slug' => 'unpublished',
            'title' => 'Unpublished challenge',
            'status' => 'draft',
        ]);

        $this->get(route('challenges.index', ['category' => 'backend', 'difficulty' => 'junior']))
            ->assertOk()
            ->assertSee($matching->title)
            ->assertDontSee('Database design challenge')
            ->assertDontSee('Unpublished challenge');
    }

    public function test_verified_member_can_join_a_challenge_only_once(): void
    {
        $challenge = $this->createChallenge();
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('challenges.show', $challenge))
            ->assertOk()
            ->assertSee('Build a small feature.')
            ->assertSee(__('ui.start_challenge'));

        $this->actingAs($user)
            ->post(route('challenges.join', $challenge))
            ->assertRedirect(route('challenges.show', $challenge));
        $this->post(route('challenges.join', $challenge))
            ->assertRedirect(route('challenges.show', $challenge));

        $this->assertDatabaseCount('challenge_participants', 1);
        $this->assertDatabaseHas('challenge_participants', [
            'challenge_id' => $challenge->id,
            'user_id' => $user->id,
            'status' => 'in_progress',
        ]);
    }

    public function test_submission_versions_are_preserved_and_update_participation_status(): void
    {
        $this->seed(RoleSeeder::class);
        $challenge = $this->createChallenge();
        $expert = $challenge->author;
        $expert->roles()->attach(Role::where('slug', 'expert')->firstOrFail());
        $user = User::factory()->create();
        $this->actingAs($user)->post(route('challenges.join', $challenge));

        $this->post(route('challenges.submissions.store', $challenge), [
            'repository_url' => 'https://github.com/developer/sample-project',
            'notes' => 'First version',
        ])->assertRedirect(route('challenges.show', $challenge));

        $firstSubmission = $challenge->participants()->where('user_id', $user->id)->firstOrFail()
            ->submissions()->where('version', 1)->firstOrFail();
        $this->actingAs($expert)
            ->post(route('submission-reviews.store', $firstSubmission), [
                'decision' => 'revision_requested',
                'overall_score' => 68,
                'criteria_scores' => [4],
                'feedback' => 'Please improve the validation.',
                'improvements' => 'Cover the invalid input case.',
            ])
            ->assertRedirect(route('submission-reviews.index'));

        $this->actingAs($user);
        $this->post(route('challenges.submissions.store', $challenge), [
            'repository_url' => 'https://gitlab.com/developer/sample-project',
            'notes' => 'Updated version',
        ])->assertRedirect(route('challenges.show', $challenge));

        $this->assertDatabaseCount('submissions', 2);
        $participantId = ChallengeParticipant::where('challenge_id', $challenge->id)
            ->where('user_id', $user->id)
            ->value('id');
        $this->assertDatabaseHas('submissions', [
            'participant_id' => $participantId,
            'version' => 1,
            'notes' => 'First version',
        ]);
        $this->assertDatabaseHas('submissions', [
            'participant_id' => $participantId,
            'version' => 2,
            'notes' => 'Updated version',
        ]);
        $this->assertDatabaseHas('challenge_participants', [
            'challenge_id' => $challenge->id,
            'user_id' => $user->id,
            'status' => 'submitted',
        ]);
        $this->assertDatabaseHas('submission_reviews', [
            'submission_id' => $firstSubmission->id,
            'decision' => 'revision_requested',
            'overall_score' => 68,
        ]);

        $this->get(route('challenges.show', $challenge))
            ->assertOk()
            ->assertSee(__('ui.submission_history'))
            ->assertSee('First version')
            ->assertSee('Updated version')
            ->assertSee('Please improve the validation.');
    }

    public function test_submission_accepts_only_github_or_gitlab_repository_urls(): void
    {
        $challenge = $this->createChallenge();
        $user = User::factory()->create();
        $this->actingAs($user)->post(route('challenges.join', $challenge));

        $this->from(route('challenges.show', $challenge))
            ->post(route('challenges.submissions.store', $challenge), [
                'repository_url' => 'https://github.com.attacker.test/owner/repo',
            ])
            ->assertRedirect(route('challenges.show', $challenge))
            ->assertSessionHasErrors('repository_url');

        $this->assertDatabaseCount('submissions', 0);
    }

    public function test_premium_challenge_content_and_participation_are_server_side_gated(): void
    {
        $challenge = $this->createChallenge([
            'slug' => 'premium-task',
            'title' => 'Premium challenge',
            'instructions' => 'Secret premium instructions',
            'is_premium' => true,
        ]);
        $user = User::factory()->create();

        $this->get(route('challenges.show', $challenge))
            ->assertOk()
            ->assertSee(__('ui.premium_challenge'))
            ->assertDontSee('Secret premium instructions');

        $this->actingAs($user)
            ->post(route('challenges.join', $challenge))
            ->assertForbidden();

        $this->seed(RoleSeeder::class);
        $user->roles()->attach(Role::where('slug', 'premium_member')->firstOrFail());

        $this->actingAs($user)
            ->get(route('challenges.show', $challenge))
            ->assertOk()
            ->assertSee('Secret premium instructions');
    }

    public function test_expert_can_create_and_submit_a_draft_for_review(): void
    {
        $this->seed([RoleSeeder::class, ChallengeCategorySeeder::class, TechnologySeeder::class]);
        $expert = User::factory()->create();
        $expert->roles()->attach(Role::where('slug', 'expert')->firstOrFail());

        $this->actingAs($expert)
            ->post(route('challenge-management.store'), [
                'title' => 'A new Laravel task',
                'slug' => 'a-new-laravel-task',
                'category_id' => ChallengeCategory::where('slug', 'backend')->value('id'),
                'summary' => 'Create a useful feature.',
                'instructions' => 'Implement and document the feature.',
                'evaluation_criteria' => 'Review quality and tests.',
                'difficulty' => 'junior',
                'estimated_hours' => 4,
                'format' => 'independent',
                'is_premium' => 0,
                'technology_ids' => [Technology::where('slug', 'laravel')->value('id')],
                'resources' => ['https://laravel.com/docs'],
            ])
            ->assertRedirect();

        $challenge = Challenge::where('slug', 'a-new-laravel-task')->firstOrFail();
        $this->assertSame('draft', $challenge->status);
        $this->assertSame($expert->id, $challenge->author_id);
        $this->assertSame(['https://laravel.com/docs'], $challenge->resources);
        $this->get(route('challenge-management.index'))->assertOk()->assertSee($challenge->title);
        $this->get(route('challenge-management.edit', $challenge))->assertOk()->assertSee(__('ui.save_draft'));
        $this->get(route('challenge-management.show', $challenge))->assertOk()->assertSee($challenge->title);

        $this->actingAs($expert)
            ->post(route('challenge-management.submit-review', $challenge))
            ->assertRedirect(route('challenge-management.index'));

        $this->assertDatabaseHas('challenges', [
            'id' => $challenge->id,
            'status' => 'pending_review',
        ]);
        $this->get(route('challenge-management.show', $challenge))
            ->assertOk()
            ->assertSee(__('ui.challenge_status_pending_review'));
        $this->get(route('challenges.index'))
            ->assertOk()
            ->assertDontSee('A new Laravel task');
        $this->get(route('challenges.show', $challenge))->assertNotFound();
    }

    public function test_regular_member_cannot_open_challenge_management_or_create_challenges(): void
    {
        $member = User::factory()->create();

        $this->actingAs($member)
            ->get(route('challenge-management.index'))
            ->assertForbidden();

        $this->post(route('challenge-management.store'), [])
            ->assertForbidden();
    }

    public function test_moderator_can_publish_pending_challenges_and_expert_cannot(): void
    {
        $this->seed(RoleSeeder::class);
        $challenge = $this->createChallenge([
            'slug' => 'pending-task',
            'title' => 'Pending task',
            'status' => 'pending_review',
        ]);
        $expert = User::factory()->create();
        $expert->roles()->attach(Role::where('slug', 'expert')->firstOrFail());
        $moderator = User::factory()->create();
        $moderator->roles()->attach(Role::where('slug', 'moderator')->firstOrFail());

        $this->actingAs($expert)
            ->get(route('challenge-management.edit', $challenge))
            ->assertForbidden();

        $this->actingAs($moderator)
            ->get(route('challenge-management.review', $challenge))
            ->assertOk()
            ->assertSee(__('ui.approve_and_publish'));

        $this->actingAs($expert)
            ->post(route('challenge-management.publish', $challenge))
            ->assertForbidden();

        $this->actingAs($moderator)
            ->post(route('challenge-management.publish', $challenge))
            ->assertRedirect(route('challenge-management.index'));

        $this->assertDatabaseHas('challenges', [
            'id' => $challenge->id,
            'status' => 'published',
            'reviewed_by' => $moderator->id,
        ]);
        $this->assertNotNull($challenge->fresh()->published_at);
        $this->get(route('challenges.show', $challenge))
            ->assertOk()
            ->assertSee('Pending task');
    }

    public function test_moderator_can_return_a_pending_challenge_to_its_author_for_changes(): void
    {
        $this->seed(RoleSeeder::class);
        $challenge = $this->createChallenge([
            'slug' => 'changes-task',
            'status' => 'pending_review',
        ]);
        $moderator = User::factory()->create();
        $moderator->roles()->attach(Role::where('slug', 'moderator')->firstOrFail());

        $this->actingAs($moderator)
            ->post(route('challenge-management.request-changes', $challenge), [
                'review_notes' => 'Please clarify the acceptance criteria.',
            ])
            ->assertRedirect(route('challenge-management.index'));

        $this->assertDatabaseHas('challenges', [
            'id' => $challenge->id,
            'status' => 'draft',
            'reviewed_by' => $moderator->id,
            'review_notes' => 'Please clarify the acceptance criteria.',
        ]);
    }

    private function createChallenge(array $overrides = []): Challenge
    {
        $categorySlug = $overrides['category_slug'] ?? 'backend';
        unset($overrides['category_slug']);

        $category = ChallengeCategory::firstOrCreate(
            ['slug' => $categorySlug],
            ['name_uz' => 'Backend', 'name_ru' => 'Бэкенд']
        );
        $technology = Technology::firstOrCreate(
            ['slug' => 'laravel'],
            ['name' => 'Laravel', 'category' => 'framework']
        );

        $challenge = Challenge::create(array_merge([
            'category_id' => $category->id,
            'author_id' => User::factory()->create()->id,
            'title' => 'Starter challenge',
            'slug' => 'starter-challenge',
            'summary' => 'A practical backend task.',
            'instructions' => 'Build a small feature.',
            'evaluation_criteria' => 'Clarity and correctness.',
            'difficulty' => 'beginner',
            'estimated_hours' => 3,
            'format' => 'independent',
            'status' => 'published',
            'is_premium' => false,
            'published_at' => now(),
        ], $overrides));
        $challenge->technologies()->attach($technology);

        return $challenge;
    }
}
