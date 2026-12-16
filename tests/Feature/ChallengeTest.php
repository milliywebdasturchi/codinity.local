<?php

namespace Tests\Feature;

use App\Models\Challenge;
use App\Models\ChallengeCategory;
use App\Models\ChallengeParticipant;
use App\Models\Role;
use App\Models\Setting;
use App\Models\Technology;
use App\Models\User;
use Database\Seeders\ChallengeCategorySeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\TechnologySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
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
            ->assertSee('Build a small feature.');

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
        $challenge = $this->createChallenge();
        $challenge->languages()->create(['language' => 'php', 'starter_code' => 'function f() {}', 'driver_code' => '<?php {{USER_CODE}}']);
        $challenge->tests()->create(['input' => '1', 'expected_output' => '2', 'is_sample' => true, 'position' => 1]);
        Setting::create(['key' => 'judge_base_url', 'value' => 'https://judge.test']);
        $user = User::factory()->create();
        $answer = fn (string $stdout) => ['stdout' => base64_encode($stdout), 'stderr' => null, 'compile_output' => null, 'message' => null, 'status' => ['id' => 3, 'description' => 'Accepted'], 'time' => '0.01', 'memory' => 1000];
        Http::fake(['judge.test/submissions*' => Http::sequence()->push($answer('3'))->push($answer('2'))]);

        // No "join" step: the first submission creates the participation.
        $this->actingAs($user)->postJson(route('challenges.submit', $challenge), ['language' => 'php', 'code' => 'function f() { return 1; }'])
            ->assertOk()->assertJsonPath('status', 'wrong_answer');
        $this->assertDatabaseHas('challenge_participants', ['challenge_id' => $challenge->id, 'user_id' => $user->id, 'status' => 'in_progress']);

        $this->postJson(route('challenges.submit', $challenge), ['language' => 'php', 'code' => 'function f() { return 2; }'])
            ->assertOk()->assertJsonPath('status', 'accepted');

        $participantId = ChallengeParticipant::where('challenge_id', $challenge->id)->where('user_id', $user->id)->value('id');
        $this->assertDatabaseCount('submissions', 2);
        $this->assertDatabaseHas('submissions', ['participant_id' => $participantId, 'version' => 1, 'status' => 'wrong_answer', 'code' => 'function f() { return 1; }']);
        $this->assertDatabaseHas('submissions', ['participant_id' => $participantId, 'version' => 2, 'status' => 'accepted']);
        $this->assertDatabaseHas('challenge_participants', ['id' => $participantId, 'status' => 'accepted']);

        $this->get(route('challenges.show', $challenge))
            ->assertOk()
            ->assertSee(__('ui.ws_tab_submissions'))
            ->assertSee(__('ui.submission_status_wrong_answer'))
            ->assertSee(__('ui.submission_status_accepted'));
    }

    public function test_submission_requires_a_known_language_and_has_no_repository_link(): void
    {
        $challenge = $this->createChallenge();
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson(route('challenges.submit', $challenge), ['repository_url' => 'https://github.com/developer/sample-project'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['language', 'code']);

        $this->assertDatabaseCount('submissions', 0);
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasColumn('submissions', 'repository_url'));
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
                'time_limit_ms' => 3000,
                'languages' => [
                    'php' => ['starter_code' => 'function add($a, $b) {}', 'driver_code' => '<?php {{USER_CODE}} echo add(1, 2);'],
                    'python' => ['starter_code' => '', 'driver_code' => ''],
                ],
                'tests' => [
                    ['input' => '1 2', 'expected_output' => '3', 'is_sample' => 1],
                    ['input' => '', 'expected_output' => '', 'is_sample' => 0],
                    ['input' => '5 5', 'expected_output' => '10', 'is_sample' => 0],
                ],
            ])
            ->assertRedirect();

        $challenge = Challenge::where('slug', 'a-new-laravel-task')->firstOrFail();
        $this->assertSame('draft', $challenge->status);
        $this->assertSame($expert->id, $challenge->author_id);
        $this->assertSame(['https://laravel.com/docs'], $challenge->resources);
        $this->assertSame(3000, $challenge->time_limit_ms);
        $this->assertSame(128000, $challenge->memory_limit_kb);
        $this->assertSame(['php'], $challenge->languages()->pluck('language')->all());
        $this->assertSame(['3', '10'], $challenge->tests()->pluck('expected_output')->all());
        $this->assertSame([true, false], $challenge->tests()->pluck('is_sample')->map(fn ($sample) => (bool) $sample)->all());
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

    public function test_a_draft_without_languages_or_tests_cannot_be_sent_for_review(): void
    {
        $this->seed([RoleSeeder::class]);
        $challenge = $this->createChallenge(['status' => 'draft']);
        $expert = $challenge->author;
        $expert->roles()->attach(Role::where('slug', 'expert')->firstOrFail());

        $this->actingAs($expert)
            ->post(route('challenge-management.submit-review', $challenge))
            ->assertSessionHasErrors('content');
        $this->assertSame('draft', $challenge->fresh()->status);
    }

    public function test_a_driver_must_contain_the_user_code_placeholder(): void
    {
        $this->seed([RoleSeeder::class, ChallengeCategorySeeder::class, TechnologySeeder::class]);
        $expert = User::factory()->create();
        $expert->roles()->attach(Role::where('slug', 'expert')->firstOrFail());

        $this->actingAs($expert)
            ->post(route('challenge-management.store'), [
                'title' => 'Broken driver',
                'slug' => 'broken-driver',
                'category_id' => ChallengeCategory::where('slug', 'backend')->value('id'),
                'summary' => 'S',
                'instructions' => 'I',
                'difficulty' => 'junior',
                'is_premium' => 0,
                'technology_ids' => [Technology::where('slug', 'php')->value('id')],
                'languages' => ['php' => ['starter_code' => 'function f() {}', 'driver_code' => '<?php echo 1;'], 'cobol' => ['driver_code' => '{{USER_CODE}}']],
            ])
            ->assertSessionHasErrors(['languages.php.driver_code', 'languages']);

        $this->assertDatabaseCount('challenges', 0);
    }
    public function test_guest_sees_the_workspace_with_a_sign_in_button_instead_of_run_and_submit(): void
    {
        $challenge = $this->createChallenge();
        $challenge->languages()->create(['language' => 'php', 'starter_code' => 'STARTER-MARK', 'driver_code' => '<?php {{USER_CODE}}']);

        $this->get(route('challenges.show', $challenge))
            ->assertOk()
            ->assertSee('STARTER-MARK')
            ->assertSee(route('challenges.sign-in', $challenge), false)
            ->assertDontSee('id="ws-run"', false)
            ->assertDontSee('id="ws-submit"', false);

        $this->get(route('challenges.sign-in', $challenge))
            ->assertRedirect(route('login'))
            ->assertSessionHas('url.intended', route('challenges.show', $challenge));
    }

    public function test_previous_next_and_random_links_follow_the_published_order(): void
    {
        $first = $this->createChallenge(['slug' => 'first', 'title' => 'First task']);
        $second = $this->createChallenge(['slug' => 'second', 'title' => 'Second task']);
        $this->createChallenge(['slug' => 'third-draft', 'title' => 'Third task', 'status' => 'draft']);

        $this->get(route('challenges.show', $first))->assertOk()->assertSee(route('challenges.show', $second), false);
        $this->get(route('challenges.show', $second))->assertOk()->assertSee(route('challenges.show', $first), false);

        $this->get(route('challenges.random', ['from' => 'first']))->assertRedirect(route('challenges.show', $second));
    }

    public function test_catalogue_table_shows_acceptance_rate_and_the_members_progress(): void
    {
        $challenge = $this->createChallenge(['slug' => 'rated', 'title' => 'Rated task']);
        $this->createChallenge(['slug' => 'untouched', 'title' => 'Untouched task']);
        $member = User::factory()->create();
        $other = User::factory()->create();

        foreach ([[$member, 'accepted', 'accepted'], [$other, 'wrong_answer', 'in_progress']] as [$user, $submissionStatus, $participantStatus]) {
            $participant = ChallengeParticipant::create(['challenge_id' => $challenge->id, 'user_id' => $user->id, 'status' => $participantStatus, 'started_at' => now()]);
            $participant->submissions()->create(['version' => 1, 'language' => 'php', 'code' => 'x', 'status' => $submissionStatus, 'submitted_at' => now()]);
        }

        $this->actingAs($member)
            ->get(route('challenges.index'))
            ->assertOk()
            ->assertSee('Rated task')
            ->assertSee('50.0%')
            ->assertSee(__('ui.idx_state_solved'));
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
