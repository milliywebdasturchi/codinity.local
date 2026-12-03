<?php

namespace Tests\Feature;

use App\Models\Challenge;
use App\Models\ChallengeCategory;
use App\Models\Role;
use App\Models\Submission;
use App\Models\SubmissionReview;
use App\Models\Technology;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubmissionReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_challenge_expert_can_score_a_submission_and_participant_sees_the_review(): void
    {
        $this->seed(RoleSeeder::class);
        $expert = $this->createExpert();
        $challenge = $this->createChallenge($expert);
        $participant = User::factory()->create();
        $submission = $this->submitSolution($challenge, $participant);

        $this->actingAs($expert)
            ->get(route('submission-reviews.show', $submission))
            ->assertOk()
            ->assertSee('Clarity')
            ->assertSee('Automated tests')
            ->assertSee($submission->repository_url);

        $this->actingAs($expert)
            ->post(route('submission-reviews.store', $submission), [
                'decision' => 'accepted',
                'overall_score' => 92,
                'criteria_scores' => [4, 5],
                'feedback' => 'Strong implementation and clear test coverage.',
                'strengths' => 'Good separation of concerns.',
                'improvements' => 'Consider a shorter method name.',
                'recommendations' => 'Continue adding edge-case tests.',
            ])
            ->assertRedirect(route('submission-reviews.index'));

        $review = SubmissionReview::where('submission_id', $submission->id)->firstOrFail();
        $this->assertEquals(92, $review->overall_score);
        $this->assertSame([
            ['criterion' => 'Clarity', 'score' => 4],
            ['criterion' => 'Automated tests', 'score' => 5],
        ], $review->criteria_scores);
        $this->assertSame($expert->id, $review->reviewer_id);
        $this->assertDatabaseHas('challenge_participants', [
            'challenge_id' => $challenge->id,
            'user_id' => $participant->id,
            'status' => 'accepted',
        ]);
        $this->assertNotNull($participant->challengeParticipations()->firstOrFail()->fresh()->completed_at);
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $participant->id,
            'notifiable_type' => User::class,
        ]);

        $this->actingAs($participant)
            ->get(route('challenges.show', $challenge))
            ->assertOk()
            ->assertSee(__('ui.participant_status_accepted'))
            ->assertSee('Strong implementation and clear test coverage.')
            ->assertSee('4/5')
            ->assertDontSee(__('ui.submit_solution'));

        $this->get(route('notifications.index'))
            ->assertOk()
            ->assertSee(__('ui.notification_submission_review', [
                'challenge' => $challenge->title,
                'decision' => __('ui.participant_status_accepted'),
                'score' => 92,
            ]));
    }

    public function test_review_queue_is_limited_to_owned_challenges_unless_user_is_moderator(): void
    {
        $this->seed(RoleSeeder::class);
        $expert = $this->createExpert();
        $challenge = $this->createChallenge($expert);
        $participant = User::factory()->create();
        $submission = $this->submitSolution($challenge, $participant);
        $otherExpert = $this->createExpert();
        $moderator = User::factory()->create();
        $moderator->roles()->attach(Role::where('slug', 'moderator')->firstOrFail());
        $member = User::factory()->create();

        $this->actingAs($otherExpert)
            ->get(route('submission-reviews.index'))
            ->assertOk()
            ->assertDontSee($challenge->title);
        $this->get(route('submission-reviews.show', $submission))->assertForbidden();

        $this->actingAs($member)
            ->get(route('submission-reviews.index'))
            ->assertForbidden();

        $this->actingAs($moderator)
            ->get(route('submission-reviews.show', $submission))
            ->assertOk();
    }

    public function test_rejected_submission_is_final_and_cannot_be_resubmitted(): void
    {
        $this->seed(RoleSeeder::class);
        $expert = $this->createExpert();
        $challenge = $this->createChallenge($expert);
        $participant = User::factory()->create();
        $submission = $this->submitSolution($challenge, $participant);

        $this->actingAs($expert)
            ->post(route('submission-reviews.store', $submission), [
                'decision' => 'rejected',
                'overall_score' => 25,
                'criteria_scores' => [1, 1],
                'feedback' => 'The submitted solution does not meet the requirements.',
            ])
            ->assertRedirect(route('submission-reviews.index'));

        $this->actingAs($participant)
            ->get(route('challenges.show', $challenge))
            ->assertOk()
            ->assertSee(__('ui.participant_status_rejected'))
            ->assertDontSee(__('ui.submit_solution'));

        $this->post(route('challenges.submissions.store', $challenge), [
            'repository_url' => 'https://github.com/developer/another-project',
        ])->assertStatus(409);

        $this->assertDatabaseCount('submissions', 1);
    }

    private function createExpert(): User
    {
        $expert = User::factory()->create();
        $expert->roles()->attach(Role::where('slug', 'expert')->firstOrFail());

        return $expert;
    }

    private function createChallenge(User $author): Challenge
    {
        $category = ChallengeCategory::create([
            'slug' => 'backend',
            'name_uz' => 'Backend',
            'name_ru' => 'Бэкенд',
            'is_active' => true,
        ]);
        $technology = Technology::create([
            'slug' => 'laravel',
            'name' => 'Laravel',
            'category' => 'framework',
        ]);
        $challenge = Challenge::create([
            'category_id' => $category->id,
            'author_id' => $author->id,
            'title' => 'Reviewable challenge',
            'slug' => 'reviewable-challenge',
            'summary' => 'A practical challenge for review tests.',
            'instructions' => 'Implement the required feature.',
            'evaluation_criteria' => "Clarity\nAutomated tests",
            'difficulty' => 'junior',
            'format' => 'independent',
            'status' => 'published',
            'is_premium' => false,
            'published_at' => now(),
        ]);
        $challenge->technologies()->attach($technology);

        return $challenge;
    }

    private function submitSolution(Challenge $challenge, User $participant): Submission
    {
        $this->actingAs($participant)
            ->post(route('challenges.join', $challenge))
            ->assertRedirect(route('challenges.show', $challenge));

        $this->post(route('challenges.submissions.store', $challenge), [
            'repository_url' => 'https://github.com/developer/reviewable-project',
            'notes' => 'Please review this implementation.',
        ])->assertRedirect(route('challenges.show', $challenge));

        return Submission::firstOrFail();
    }
}
