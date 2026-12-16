<?php

namespace Tests\Feature;

use App\Models\Challenge;
use App\Models\ChallengeCategory;
use App\Models\Role;
use App\Models\Setting;
use App\Models\Submission;
use App\Models\User;
use App\Services\JudgeSettings;
use App\Services\XpService;
use Database\Seeders\AlgorithmicChallengeSeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class CodeJudgeTest extends TestCase
{
    use RefreshDatabase;

    private const USER_CODE = 'function double($n) { return $n * 2; } // USER-MARK';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    // ---- Run -------------------------------------------------------------------------------

    public function test_run_checks_all_tests_including_hidden_ones_and_saves_nothing(): void
    {
        $this->configureJudge();
        $challenge = $this->challenge();
        Http::fake(['judge.test/submissions*' => Http::sequence()
            ->push($this->judge0("2\n"))->push($this->judge0("4\n"))->push($this->judge0("6\n"))->push($this->judge0("8\n"))]);

        $response = $this->actingAs(User::factory()->create())
            ->postJson(route('challenges.run', $challenge), ['language' => 'php', 'code' => self::USER_CODE])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('custom', false)
            ->assertJsonPath('status', 'accepted')
            ->assertJsonPath('all_passed', true)
            ->assertJsonPath('already_solved', false)
            ->assertJsonPath('passed', 4)
            ->assertJsonPath('total', 4)
            ->assertJsonPath('results.0.hidden', false)
            ->assertJsonPath('results.0.passed', true)
            ->assertJsonPath('results.0.input', '1')
            ->assertJsonPath('results.1.expected', '4')
            ->assertJsonPath('results.2.hidden', true)
            ->assertJsonPath('results.2.passed', true)
            ->assertJsonPath('results.2.index', 3)
            ->assertJsonMissingPath('results.2.input')
            ->assertJsonMissingPath('results.2.expected')
            ->assertJsonMissingPath('results.2.actual')
            ->assertJsonMissingPath('results.3.input');

        // The hidden test data never reaches the browser.
        $this->assertStringNotContainsString('HIDDEN-INPUT', $response->getContent());

        // All four tests ran, with the user's code put into the hidden driver.
        Http::assertSentCount(4);
        Http::assertSent(function (Request $request) {
            $source = base64_decode($request['source_code']);

            return str_contains($source, 'USER-MARK') && ! str_contains($source, '{{USER_CODE}}') && str_contains($source, 'DRIVER-MARK');
        });
        $this->assertDatabaseCount('submissions', 0);
        $this->assertDatabaseCount('challenge_participants', 0);
    }

    public function test_run_reports_wrong_answer_with_expected_and_actual_output(): void
    {
        $this->configureJudge();
        $challenge = $this->challenge();
        Http::fake(['judge.test/submissions*' => Http::sequence()
            ->push($this->judge0("2\n"))->push($this->judge0("5\n"))->push($this->judge0("6\n"))->push($this->judge0("0\n"))]);

        $this->actingAs(User::factory()->create())
            ->postJson(route('challenges.run', $challenge), ['language' => 'php', 'code' => self::USER_CODE])
            ->assertOk()
            ->assertJsonPath('status', 'wrong_answer')
            ->assertJsonPath('all_passed', false)
            ->assertJsonPath('passed', 2)
            ->assertJsonPath('total', 4)
            ->assertJsonPath('results.1.passed', false)
            ->assertJsonPath('results.1.status', 'wrong_answer')
            ->assertJsonPath('results.1.expected', '4')
            ->assertJsonPath('results.1.actual', '5')
            // A failed hidden test shows only its number and verdict.
            ->assertJsonPath('results.3.hidden', true)
            ->assertJsonPath('results.3.passed', false)
            ->assertJsonPath('results.3.status', 'wrong_answer')
            ->assertJsonMissingPath('results.3.expected')
            ->assertJsonMissingPath('results.3.actual');
    }

    public function test_run_tells_when_the_problem_is_already_solved(): void
    {
        $this->configureJudge();
        $challenge = $this->challenge();
        $user = User::factory()->create();
        $user->challengeParticipations()->create(['challenge_id' => $challenge->id, 'status' => 'accepted', 'started_at' => now(), 'completed_at' => now()]);
        Http::fake(['judge.test/submissions*' => Http::sequence()
            ->push($this->judge0("2\n"))->push($this->judge0("4\n"))->push($this->judge0("6\n"))->push($this->judge0("8\n"))]);

        $this->actingAs($user)
            ->postJson(route('challenges.run', $challenge), ['language' => 'php', 'code' => self::USER_CODE])
            ->assertOk()
            ->assertJsonPath('all_passed', true)
            ->assertJsonPath('already_solved', true);
        $this->assertDatabaseCount('submissions', 0);
    }

    public function test_run_reports_compile_error_once(): void
    {
        $this->configureJudge();
        $challenge = $this->challenge();
        Http::fake(['judge.test/submissions*' => Http::response($this->judge0('', 6, '', 'Parse error: unexpected }'))]);

        $this->actingAs(User::factory()->create())
            ->postJson(route('challenges.run', $challenge), ['language' => 'php', 'code' => self::USER_CODE])
            ->assertOk()
            ->assertJsonPath('status', 'compile_error')
            ->assertJsonPath('compile_output', 'Parse error: unexpected }')
            ->assertJsonPath('results', []);

        Http::assertSentCount(1);
    }

    public function test_run_with_custom_input_returns_only_the_output(): void
    {
        $this->configureJudge();
        $challenge = $this->challenge();
        Http::fake(['judge.test/submissions*' => Http::response($this->judge0("42\n"))]);

        $this->actingAs(User::factory()->create())
            ->postJson(route('challenges.run', $challenge), ['language' => 'php', 'code' => self::USER_CODE, 'input' => '21'])
            ->assertOk()
            ->assertJsonPath('custom', true)
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('stdout', "42\n")
            ->assertJsonMissingPath('results');

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request) => base64_decode($request['stdin']) === '21');
    }

    public function test_run_without_a_configured_runner_says_so(): void
    {
        $challenge = $this->challenge();
        Http::fake();

        $this->actingAs(User::factory()->create())
            ->postJson(route('challenges.run', $challenge), ['language' => 'php', 'code' => self::USER_CODE])
            ->assertStatus(503)
            ->assertJsonPath('ok', false)
            ->assertJsonPath('error', 'not_configured')
            ->assertJsonPath('message', __('ui.judge_not_configured'));

        Http::assertNothingSent();
    }

    public function test_run_survives_an_unreachable_runner(): void
    {
        $this->configureJudge();
        $challenge = $this->challenge();
        Http::fake(['judge.test/submissions*' => Http::response('boom', 500)]);

        $this->actingAs(User::factory()->create())
            ->postJson(route('challenges.run', $challenge), ['language' => 'php', 'code' => self::USER_CODE])
            ->assertStatus(503)
            ->assertJsonPath('error', 'unavailable');
    }

    // ---- Submit ----------------------------------------------------------------------------

    public function test_submit_accepted_saves_the_result_and_awards_xp_once(): void
    {
        $this->configureJudge();
        $challenge = $this->challenge();
        $user = User::factory()->create();
        $xp = new XpService;
        Http::fake(['judge.test/submissions*' => Http::sequence()
            ->push($this->judge0("2\n", 3, '', '', '0.020', 3000))
            ->push($this->judge0("4\n", 3, '', '', '0.050', 5000))
            ->push($this->judge0("6\n"))
            ->push($this->judge0("8\n"))
            // 2nd submission: the first sample passes, the second does not
            ->push($this->judge0("2\n"))->push($this->judge0("2\n"))
            // 3rd submission: everything passes again
            ->push($this->judge0("2\n"))->push($this->judge0("4\n"))->push($this->judge0("6\n"))->push($this->judge0("8\n"))]);

        $this->actingAs($user)
            ->postJson(route('challenges.submit', $challenge), ['language' => 'php', 'code' => self::USER_CODE])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('status', 'accepted')
            ->assertJsonPath('first_accepted', true)
            ->assertJsonPath('xp_awarded', 20)
            ->assertJsonPath('submission.version', 1)
            ->assertJsonPath('submission.language', 'php')
            ->assertJsonPath('submission.passed_tests', 4)
            ->assertJsonPath('submission.total_tests', 4)
            ->assertJsonPath('submission.runtime_ms', 50)
            ->assertJsonPath('submission.memory_kb', 5000);

        $this->assertDatabaseHas('challenge_participants', ['challenge_id' => $challenge->id, 'user_id' => $user->id, 'status' => 'accepted']);
        $this->assertDatabaseHas('submissions', ['version' => 1, 'status' => 'accepted', 'language' => 'php', 'code' => self::USER_CODE]);
        $this->assertSame(1, $xp->summary($user)['counts']['challenge']);

        // The same problem solved again: another submission, but no second XP.
        $same = $this->postJson(route('challenges.submit', $challenge), ['language' => 'php', 'code' => self::USER_CODE]);
        $same->assertOk()->assertJsonPath('status', 'wrong_answer')->assertJsonPath('xp_awarded', 0);

        $this->postJson(route('challenges.submit', $challenge), ['language' => 'php', 'code' => self::USER_CODE])
            ->assertOk()
            ->assertJsonPath('first_accepted', false)
            ->assertJsonPath('xp_awarded', 0)
            ->assertJsonPath('submission.version', 3);

        $this->assertDatabaseCount('challenge_participants', 1);
        $this->assertDatabaseCount('submissions', 3);
        $this->assertSame(1, $xp->summary($user)['counts']['challenge']);
        $this->assertSame('accepted', $user->challengeParticipations()->sole()->status);
    }

    public function test_submit_wrong_answer_on_a_hidden_test_reveals_only_its_number(): void
    {
        $this->configureJudge();
        $challenge = $this->challenge();
        $user = User::factory()->create();
        Http::fake(['judge.test/submissions*' => Http::sequence()
            ->push($this->judge0("2\n"))->push($this->judge0("4\n"))->push($this->judge0("99\n"))]);

        $response = $this->actingAs($user)
            ->postJson(route('challenges.submit', $challenge), ['language' => 'php', 'code' => self::USER_CODE])
            ->assertOk()
            ->assertJsonPath('status', 'wrong_answer')
            ->assertJsonPath('first_accepted', false)
            ->assertJsonPath('xp_awarded', 0)
            ->assertJsonPath('submission.passed_tests', 2)
            ->assertJsonPath('submission.total_tests', 4)
            ->assertJsonPath('submission.details.failed_test', 3)
            ->assertJsonPath('submission.details.is_sample', false)
            ->assertJsonMissingPath('submission.details.input')
            ->assertJsonMissingPath('submission.details.expected')
            ->assertJsonMissingPath('submission.details.actual');

        $this->assertStringNotContainsString('HIDDEN-INPUT', $response->getContent());
        $this->assertSame('in_progress', $user->challengeParticipations()->sole()->status);
    }

    public function test_submit_failing_a_sample_test_shows_input_expected_and_actual(): void
    {
        $this->configureJudge();
        $challenge = $this->challenge();
        Http::fake(['judge.test/submissions*' => Http::response($this->judge0("7\n"))]);

        $this->actingAs(User::factory()->create())
            ->postJson(route('challenges.submit', $challenge), ['language' => 'php', 'code' => self::USER_CODE])
            ->assertOk()
            ->assertJsonPath('submission.details.failed_test', 1)
            ->assertJsonPath('submission.details.is_sample', true)
            ->assertJsonPath('submission.details.input', '1')
            ->assertJsonPath('submission.details.expected', '2')
            ->assertJsonPath('submission.details.actual', '7');
    }

    public function test_submit_compile_error_time_limit_and_runtime_error_are_told_apart(): void
    {
        $this->configureJudge();
        $challenge = $this->challenge();
        $user = User::factory()->create();
        $this->actingAs($user);

        Http::fake(['judge.test/submissions*' => Http::sequence()
            ->push($this->judge0('', 6, '', 'syntax error near }'))
            ->push($this->judge0('', 5))
            ->push($this->judge0('', 11, 'Division by zero'))]);
        $this->postJson(route('challenges.submit', $challenge), ['language' => 'php', 'code' => self::USER_CODE])
            ->assertOk()
            ->assertJsonPath('status', 'compile_error')
            ->assertJsonPath('submission.passed_tests', 0)
            ->assertJsonPath('submission.details.compile_output', 'syntax error near }');

        $this->postJson(route('challenges.submit', $challenge), ['language' => 'php', 'code' => self::USER_CODE])
            ->assertOk()
            ->assertJsonPath('status', 'time_limit')
            ->assertJsonPath('submission.details.failed_test', 1);

        $this->postJson(route('challenges.submit', $challenge), ['language' => 'php', 'code' => self::USER_CODE])
            ->assertOk()
            ->assertJsonPath('status', 'runtime_error')
            ->assertJsonPath('submission.details.stderr', 'Division by zero');

        $this->assertSame(['compile_error', 'time_limit', 'runtime_error'], Submission::orderBy('version')->pluck('status')->all());
        $this->assertSame('in_progress', $user->challengeParticipations()->sole()->status);
    }

    public function test_trailing_whitespace_and_line_endings_are_ignored_when_comparing_output(): void
    {
        $this->configureJudge();
        $challenge = $this->challenge();
        Http::fake(['judge.test/submissions*' => Http::sequence()
            ->push($this->judge0("2  \r\n\r\n"))->push($this->judge0("  4"))->push($this->judge0("6\n"))->push($this->judge0("8   \n"))]);

        $this->actingAs(User::factory()->create())
            ->postJson(route('challenges.submit', $challenge), ['language' => 'php', 'code' => self::USER_CODE])
            ->assertOk()
            ->assertJsonPath('status', 'accepted');
    }

    public function test_submit_without_a_runner_is_refused_and_saves_nothing(): void
    {
        $challenge = $this->challenge();
        Http::fake();

        $this->actingAs(User::factory()->create())
            ->postJson(route('challenges.submit', $challenge), ['language' => 'php', 'code' => self::USER_CODE])
            ->assertStatus(503)
            ->assertJsonPath('ok', false)
            ->assertJsonPath('error', 'not_configured')
            ->assertJsonPath('message', __('ui.judge_not_configured'));

        Http::assertNothingSent();
        $this->assertDatabaseCount('submissions', 0);
        $this->assertDatabaseCount('challenge_participants', 0);
    }

    public function test_an_old_review_submission_does_not_block_a_new_one(): void
    {
        $this->configureJudge();
        $challenge = $this->challenge();
        $user = User::factory()->create();
        $participant = $user->challengeParticipations()->create(['challenge_id' => $challenge->id, 'status' => 'submitted', 'started_at' => now()]);
        $old = $participant->submissions()->create(['version' => 1, 'language' => 'php', 'code' => 'old', 'status' => 'review', 'submitted_at' => now()]);
        Http::fake(['judge.test/submissions*' => Http::sequence()
            ->push($this->judge0("2\n"))->push($this->judge0("4\n"))->push($this->judge0("6\n"))->push($this->judge0("8\n"))]);

        $this->actingAs($user)
            ->postJson(route('challenges.submit', $challenge), ['language' => 'php', 'code' => self::USER_CODE])
            ->assertOk()
            ->assertJsonPath('status', 'accepted')
            ->assertJsonPath('first_accepted', true)
            ->assertJsonPath('xp_awarded', 20)
            ->assertJsonPath('submission.version', 2);

        $this->assertSame('review', $old->fresh()->status);
        $this->assertSame('accepted', $participant->fresh()->status);
        $this->assertSame(1, (new XpService)->summary($user)['counts']['challenge']);

        // The challenge page lists the old one with a neutral label.
        $this->get(route('challenges.show', $challenge))
            ->assertOk()
            ->assertSee(__('ui.submission_status_review'));
    }

    public function test_a_wrong_answer_frees_a_participation_left_in_review(): void
    {
        $this->configureJudge();
        $challenge = $this->challenge();
        $user = User::factory()->create();
        $participant = $user->challengeParticipations()->create(['challenge_id' => $challenge->id, 'status' => 'in_review', 'started_at' => now()]);
        Http::fake(['judge.test/submissions*' => Http::response($this->judge0("7\n"))]);

        $this->actingAs($user)
            ->postJson(route('challenges.submit', $challenge), ['language' => 'php', 'code' => self::USER_CODE])
            ->assertOk()
            ->assertJsonPath('status', 'wrong_answer')
            ->assertJsonPath('xp_awarded', 0);

        $this->assertSame('in_progress', $participant->fresh()->status);
    }

    public function test_the_expert_review_of_solutions_no_longer_exists(): void
    {
        $this->assertFalse(Route::has('submission-reviews.index'));
        $this->assertFalse(Route::has('submission-reviews.show'));
        $this->assertFalse(Route::has('submission-reviews.store'));

        $admin = $this->userWith('administrator');
        $this->actingAs($admin)->get('/review/submissions')->assertNotFound();
        $this->get('/review/submissions/1')->assertNotFound();
        $this->post('/review/submissions/1', ['decision' => 'accepted'])->assertNotFound();

        // The staff sidebar has no such entry any more.
        $this->get(route('admin.dashboard'))->assertOk()->assertDontSee('/review/submissions', false);
        $this->get(route('challenge-management.index'))->assertOk()->assertDontSee('/review/submissions', false);
    }

    public function test_submit_when_the_runner_is_down_saves_nothing(): void
    {
        $this->configureJudge();
        $challenge = $this->challenge();
        Http::fake(['judge.test/submissions*' => Http::response('', 502)]);

        $this->actingAs(User::factory()->create())
            ->postJson(route('challenges.submit', $challenge), ['language' => 'php', 'code' => self::USER_CODE])
            ->assertStatus(503)
            ->assertJsonPath('error', 'unavailable');

        $this->assertDatabaseCount('submissions', 0);
    }

    public function test_the_active_task_limit_stops_a_new_participation(): void
    {
        \App\Models\Plan::where('slug', \App\Models\Plan::FREE)->update(['active_challenge_limit' => 1]);
        $this->configureJudge();
        $first = $this->challenge();
        $second = $this->challenge(['slug' => 'second', 'title' => 'Second']);
        $user = User::factory()->create();
        Http::fake(['judge.test/submissions*' => Http::response($this->judge0("0\n"))]);

        $this->actingAs($user)->postJson(route('challenges.submit', $first), ['language' => 'php', 'code' => self::USER_CODE])->assertOk();
        $this->postJson(route('challenges.submit', $second), ['language' => 'php', 'code' => self::USER_CODE])
            ->assertStatus(403)
            ->assertJsonPath('error', 'limit_reached')
            ->assertJsonPath('redirect', route('plans.index'));
    }

    // ---- Access and validation -------------------------------------------------------------

    public function test_guests_cannot_run_or_submit(): void
    {
        $challenge = $this->challenge();

        $this->postJson(route('challenges.run', $challenge), ['language' => 'php', 'code' => 'x'])->assertUnauthorized();
        $this->postJson(route('challenges.submit', $challenge), ['language' => 'php', 'code' => 'x'])->assertUnauthorized();
    }

    public function test_premium_challenges_are_closed_to_free_members(): void
    {
        $this->configureJudge();
        $challenge = $this->challenge(['is_premium' => true]);
        Http::fake(['judge.test/submissions*' => Http::response($this->judge0("2\n"))]);
        $member = User::factory()->create();

        $this->actingAs($member)
            ->postJson(route('challenges.run', $challenge), ['language' => 'php', 'code' => self::USER_CODE])
            ->assertForbidden();
        $this->postJson(route('challenges.submit', $challenge), ['language' => 'php', 'code' => self::USER_CODE])
            ->assertForbidden();
        Http::assertNothingSent();
        $this->assertDatabaseCount('challenge_participants', 0);

        $member->roles()->attach(Role::where('slug', 'premium_member')->value('id'));
        $this->postJson(route('challenges.run', $challenge->fresh()), ['language' => 'php', 'code' => self::USER_CODE])
            ->assertOk();
    }

    public function test_unpublished_challenges_cannot_be_run(): void
    {
        $this->configureJudge();
        $challenge = $this->challenge(['status' => 'draft']);

        $this->actingAs(User::factory()->create())
            ->postJson(route('challenges.run', $challenge), ['language' => 'php', 'code' => self::USER_CODE])
            ->assertNotFound();
    }

    public function test_language_and_code_are_validated(): void
    {
        $this->configureJudge();
        $challenge = $this->challenge();
        Http::fake();
        $this->actingAs(User::factory()->create());

        $this->postJson(route('challenges.run', $challenge), ['language' => 'cobol', 'code' => 'x'])->assertJsonValidationErrors('language');
        // A language the config knows but this challenge has no template for.
        $this->postJson(route('challenges.run', $challenge), ['language' => 'java', 'code' => 'x'])->assertJsonValidationErrors('language');
        $this->postJson(route('challenges.submit', $challenge), ['language' => 'php'])->assertJsonValidationErrors('code');
        $this->postJson(route('challenges.submit', $challenge), ['language' => 'php', 'code' => str_repeat('a', 65537)])->assertJsonValidationErrors('code');
        Http::assertNothingSent();
    }

    public function test_run_and_submit_are_rate_limited(): void
    {
        $challenge = $this->challenge();
        $this->actingAs(User::factory()->create());

        foreach (range(1, 20) as $i) {
            $this->postJson(route('challenges.run', $challenge), [])->assertStatus(422);
        }
        $this->postJson(route('challenges.run', $challenge), [])->assertStatus(429);

        foreach (range(1, 10) as $i) {
            $this->postJson(route('challenges.submit', $challenge), [])->assertStatus(422);
        }
        $this->postJson(route('challenges.submit', $challenge), [])->assertStatus(429);
    }

    public function test_challenge_page_offers_starter_code_but_never_the_driver_or_hidden_tests(): void
    {
        $challenge = $this->challenge();

        $this->actingAs(User::factory()->create())
            ->get(route('challenges.show', $challenge))
            ->assertOk()
            ->assertSee('STARTER-MARK')
            ->assertDontSee('DRIVER-MARK')
            ->assertDontSee('HIDDEN-INPUT');
    }

    // ---- Admin settings --------------------------------------------------------------------

    public function test_admin_saves_judge_settings_and_the_key_is_stored_encrypted(): void
    {
        $admin = $this->userWith('administrator');

        $this->actingAs($admin)->get(route('admin.judge.edit'))->assertOk();
        $this->put(route('admin.judge.update'), [
            'base_url' => 'https://judge0-ce.p.rapidapi.com/',
            'auth_mode' => 'rapidapi',
            'api_key' => 'super-secret-key',
            'rapidapi_host' => 'judge0-ce.p.rapidapi.com',
        ])->assertSessionHasNoErrors();

        $stored = Setting::read(JudgeSettings::KEY_API_KEY);
        $this->assertNotSame('super-secret-key', $stored);
        $this->assertSame('super-secret-key', Crypt::decryptString($stored));
        $this->assertSame('https://judge0-ce.p.rapidapi.com', JudgeSettings::baseUrl());
        $this->assertTrue(JudgeSettings::isConfigured());
        $this->assertSame(['X-RapidAPI-Key' => 'super-secret-key', 'X-RapidAPI-Host' => 'judge0-ce.p.rapidapi.com'], JudgeSettings::headers());
        $this->get(route('admin.judge.edit'))->assertOk()->assertDontSee('super-secret-key');
        $this->assertDatabaseHas('audit_logs', ['action' => 'judge.settings']);

        // A blank key keeps the stored one; switching to the self-hosted header works too.
        $this->put(route('admin.judge.update'), ['base_url' => 'https://judge.example.org', 'auth_mode' => 'token', 'api_key' => ''])
            ->assertSessionHasNoErrors();
        $this->assertSame(['X-Auth-Token' => 'super-secret-key'], JudgeSettings::headers());

        $this->put(route('admin.judge.update'), ['base_url' => 'https://judge.example.org', 'auth_mode' => 'token', 'clear_api_key' => '1'])
            ->assertSessionHasErrors('api_key');
        $this->put(route('admin.judge.update'), ['base_url' => 'https://judge.example.org', 'auth_mode' => 'none', 'clear_api_key' => '1'])
            ->assertSessionHasNoErrors();
        $this->assertFalse(JudgeSettings::hasApiKey());
    }

    public function test_judge_settings_reject_bad_input_and_non_admins(): void
    {
        $this->actingAs($this->userWith('moderator'))->get(route('admin.judge.edit'))->assertForbidden();
        $this->put(route('admin.judge.update'), ['auth_mode' => 'none'])->assertForbidden();
        $this->post(route('admin.judge.test'))->assertForbidden();

        $this->actingAs($this->userWith('administrator'))
            ->put(route('admin.judge.update'), ['base_url' => 'not a url', 'auth_mode' => 'magic'])
            ->assertSessionHasErrors(['base_url', 'auth_mode']);
        $this->put(route('admin.judge.update'), ['base_url' => 'https://judge.example.org', 'auth_mode' => 'rapidapi', 'api_key' => 'k'])
            ->assertSessionHasErrors('rapidapi_host');
    }

    public function test_connection_test_asks_for_the_language_list(): void
    {
        $this->actingAs($this->userWith('administrator'));

        $this->post(route('admin.judge.test'))->assertSessionHas('judge_test.ok', false);

        $this->configureJudge();
        Http::fake(['judge.test/languages' => Http::sequence()
            ->push([
                ['id' => 63, 'name' => 'JavaScript'], ['id' => 71, 'name' => 'Python'], ['id' => 68, 'name' => 'PHP'],
                ['id' => 62, 'name' => 'Java'], ['id' => 54, 'name' => 'C++'],
            ])
            ->push([['id' => 63, 'name' => 'JavaScript']])
            ->push('no', 500)]);

        $this->post(route('admin.judge.test'))->assertSessionHas('judge_test.ok', true);
        $this->post(route('admin.judge.test'))->assertSessionHas('judge_test.ok', false);
        $this->post(route('admin.judge.test'))
            ->assertSessionHas('judge_test.ok', false)
            ->assertSessionHas('judge_test.message', __('ui.judge_test_failed'));
    }

    // ---- Seeded problems and legacy XP -------------------------------------------------------

    public function test_seeded_problems_are_complete_and_seeding_is_repeatable(): void
    {
        User::factory()->create();
        $this->seed(AlgorithmicChallengeSeeder::class);
        $this->seed(AlgorithmicChallengeSeeder::class);

        $this->assertSame(8, Challenge::count());
        $this->assertSame(40, \App\Models\ChallengeLanguage::count());
        foreach (Challenge::with(['languages', 'tests'])->get() as $challenge) {
            $this->assertEqualsCanonicalizing(array_keys(config('codinity.languages')), $challenge->languages->pluck('language')->all(), $challenge->slug);
            $samples = $challenge->tests->where('is_sample', true)->count();
            $this->assertGreaterThanOrEqual(2, $samples, $challenge->slug);
            $this->assertLessThanOrEqual(3, $samples, $challenge->slug);
            $this->assertGreaterThanOrEqual(4, $challenge->tests->count() - $samples, $challenge->slug);
            foreach ($challenge->languages as $language) {
                $this->assertStringContainsString('{{USER_CODE}}', $language->driver_code);
                $this->assertStringNotContainsString('{{USER_CODE}}', $language->starter_code);
            }
        }
    }

    public function test_legacy_xp_counts_towards_the_total(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['legacy_xp' => 40])->save();

        $this->assertSame(40, (new XpService)->summary($user)['total']);
    }

    public function test_purge_command_needs_a_backup_and_keeps_the_xp(): void
    {
        $challenge = $this->challenge();
        $user = User::factory()->create();
        $participant = $user->challengeParticipations()->create(['challenge_id' => $challenge->id, 'status' => 'accepted', 'started_at' => now(), 'completed_at' => now()]);
        $participant->submissions()->create(['version' => 1, 'language' => 'php', 'code' => 'x', 'status' => 'accepted', 'submitted_at' => now()]);

        $this->artisan('codinity:purge-challenges', ['--force' => true])->assertFailed();
        $this->assertSame(1, Challenge::count());

        $backup = tempnam(sys_get_temp_dir(), 'bk');
        file_put_contents($backup, str_repeat('-- dump --'.PHP_EOL, 200).'-- Dump completed on 2026-12-15');
        $this->artisan('codinity:purge-challenges', ['--force' => true, '--backup' => $backup])->assertSuccessful();
        unlink($backup);

        $this->assertSame(0, Challenge::count());
        $this->assertDatabaseCount('challenge_participants', 0);
        $this->assertDatabaseCount('submissions', 0);
        $this->assertDatabaseCount('challenge_tests', 0);
        $this->assertSame(20, (int) $user->fresh()->legacy_xp);
        $this->assertSame(20, (new XpService)->summary($user->fresh())['total']);
    }

    // ---- Helpers ---------------------------------------------------------------------------

    private function configureJudge(): void
    {
        Setting::updateOrCreate(['key' => JudgeSettings::KEY_URL], ['value' => 'https://judge.test']);
        Setting::updateOrCreate(['key' => JudgeSettings::KEY_MODE], ['value' => 'none']);
    }

    /** A Judge0 "wait=true" answer: text fields are base64. */
    private function judge0(string $stdout = '', int $status = 3, string $stderr = '', string $compile = '', string $time = '0.010', int $memory = 3000): array
    {
        return [
            'stdout' => $stdout === '' ? null : base64_encode($stdout),
            'stderr' => $stderr === '' ? null : base64_encode($stderr),
            'compile_output' => $compile === '' ? null : base64_encode($compile),
            'message' => null,
            'status' => ['id' => $status, 'description' => 'status '.$status],
            'time' => $time,
            'memory' => $memory,
        ];
    }

    /** "Double the number": two sample tests and two hidden ones, PHP only. */
    private function challenge(array $overrides = []): Challenge
    {
        $challenge = Challenge::create(array_merge([
            'category_id' => ChallengeCategory::value('id'),
            'author_id' => User::factory()->create()->id,
            'title' => 'Double it',
            'slug' => 'double-it',
            'summary' => 'Double the number.',
            'instructions' => 'Print the number multiplied by two.',
            'difficulty' => 'beginner',
            'status' => 'published',
            'is_premium' => false,
            'published_at' => now(),
        ], $overrides));
        $challenge->languages()->create([
            'language' => 'php',
            'starter_code' => 'function double($n) { /* STARTER-MARK */ }',
            'driver_code' => "<?php\n// DRIVER-MARK\n{{USER_CODE}}\necho double((int) trim(fgets(STDIN)));",
        ]);
        foreach ([['1', '2', true], ['2', '4', true], ['3 HIDDEN-INPUT', '6', false], ['4', '8', false]] as $position => [$input, $expected, $sample]) {
            $challenge->tests()->create(['input' => $input, 'expected_output' => $expected, 'is_sample' => $sample, 'position' => $position + 1]);
        }

        return $challenge;
    }

    private function userWith(string $role): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('slug', $role)->value('id'));

        return $user;
    }
}
