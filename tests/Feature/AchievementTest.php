<?php

namespace Tests\Feature;

use App\Models\Challenge;
use App\Models\ChallengeCategory;
use App\Models\ForumCategory;
use App\Models\ForumTopic;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use App\Services\JudgeSettings;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AchievementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_accepted_solution_awards_a_badge_and_appears_on_profile(): void
    {
        $author = User::factory()->create();
        $author->roles()->attach(Role::where('slug', 'expert')->value('id'));
        $member = User::factory()->create(['username' => 'ishchi']);
        $challenge = Challenge::create([
            'category_id' => ChallengeCategory::value('id'), 'author_id' => $author->id,
            'title' => 'API topshirig‘i', 'slug' => 'api', 'summary' => 'S', 'instructions' => 'I',
            'difficulty' => 'beginner', 'format' => 'independent', 'status' => 'published', 'published_at' => now(),
        ]);
        $challenge->languages()->create(['language' => 'php', 'starter_code' => 'function f() {}', 'driver_code' => '<?php {{USER_CODE}}']);
        $challenge->tests()->create(['input' => '1', 'expected_output' => '2', 'is_sample' => true, 'position' => 1]);
        Setting::updateOrCreate(['key' => JudgeSettings::KEY_URL], ['value' => 'https://judge.test']);
        Http::fake(['judge.test/submissions*' => Http::response([
            'stdout' => base64_encode("2\n"), 'stderr' => null, 'compile_output' => null, 'message' => null,
            'status' => ['id' => 3, 'description' => 'Accepted'], 'time' => '0.01', 'memory' => 1000,
        ])]);

        $this->actingAs($member)
            ->postJson(route('challenges.submit', $challenge), ['language' => 'php', 'code' => 'function f() {}'])
            ->assertOk()
            ->assertJsonPath('status', 'accepted');

        $this->assertSame(['first-solution'], $member->achievements()->pluck('slug')->all());
        $this->get(route('profiles.show', 'ishchi'))->assertOk()->assertSee('Birinchi yechim')->assertSee($challenge->title);

        $this->artisan('codinity:sync-achievements')->assertSuccessful();
        $this->assertDatabaseCount('user_achievements', 1);
    }

    public function test_only_answers_marked_by_someone_else_count(): void
    {
        $asker = User::factory()->create();
        $helper = User::factory()->create();
        $topic = ForumTopic::create([
            'category_id' => ForumCategory::value('id'), 'author_id' => $asker->id, 'title' => 'Savol',
            'slug' => 'savol', 'body' => 'Matn', 'last_activity_at' => now(),
        ]);

        $own = $topic->replies()->create(['author_id' => $asker->id, 'body' => 'O‘zim']);
        $this->actingAs($asker)->post(route('forum.replies.helpful', $own));
        $this->assertSame(0, $asker->achievements()->count());

        $reply = $topic->replies()->create(['author_id' => $helper->id, 'body' => 'Javob']);
        $this->post(route('forum.replies.helpful', $reply));
        $this->assertSame(['helper'], $helper->achievements()->pluck('slug')->all());
    }

    public function test_only_administrators_grant_certificates(): void
    {
        $member = User::factory()->create(['username' => 'sertifikat']);
        $data = ['title' => 'Backend sertifikati', 'issued_on' => now()->toDateString()];

        $this->actingAs($member)->post(route('admin.certificates.store', $member), $data)->assertForbidden();

        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('slug', 'administrator')->value('id'));
        $this->actingAs($admin)->post(route('admin.certificates.store', $member), $data)->assertSessionHasNoErrors();
        $this->get(route('profiles.show', 'sertifikat'))->assertSee('Backend sertifikati');
        $this->get(route('admin.users.edit', $member))->assertOk();

        $this->delete(route('admin.certificates.destroy', $member->certificates()->sole()))->assertRedirect();
        $this->assertDatabaseCount('certificates', 0);
    }
}
