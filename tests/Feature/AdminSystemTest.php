<?php

namespace Tests\Feature;

use App\Models\Challenge;
use App\Models\ChallengeCategory;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSystemTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_admin_pages_open_and_members_are_refused(): void
    {
        $urls = [route('admin.roles.index'), route('admin.settings.edit'), route('admin.translations.index', ['q' => 'login']), route('admin.reports'), route('admin.projects.index')];

        $this->actingAs($this->userWith('moderator'));
        foreach ($urls as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->actingAs($this->userWith('administrator'));
        foreach ($urls as $url) {
            $this->get($url)->assertOk();
        }
        $this->get(route('admin.reports', ['export' => 'csv']))->assertOk()->assertDownload();
    }

    public function test_role_permissions_change_access(): void
    {
        $moderator = $this->userWith('moderator');
        $this->actingAs($moderator)->get(route('forum.reports'))->assertOk();

        $role = Role::where('slug', 'moderator')->sole();
        $this->actingAs($this->userWith('administrator'))
            ->put(route('admin.roles.update', $role), ['permissions' => ['challenges.moderate']])
            ->assertSessionHasNoErrors();

        $this->actingAs($moderator->fresh())->get(route('forum.reports'))->assertForbidden();
        $this->get(route('challenge-management.index'))->assertOk();
    }

    public function test_the_removed_submission_review_permission_is_gone(): void
    {
        $this->assertNotContains('submissions.review_any', config('codinity.permissions'));
        foreach (config('codinity.role_permissions') as $permissions) {
            $this->assertNotContains('submissions.review_any', $permissions);
        }
        foreach (Role::all() as $role) {
            $this->assertNotContains('submissions.review_any', $role->effectivePermissions());
        }

        $this->actingAs($this->userWith('administrator'))
            ->get(route('admin.roles.index'))
            ->assertOk()
            ->assertDontSee('submissions.review_any')
            ->assertDontSee('permission_submissions_review_any');
    }

    public function test_an_old_submission_review_notification_still_renders(): void
    {
        $user = User::factory()->create();
        $user->notifications()->create([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'type' => 'App\\Notifications\\SubmissionReviewNotification',
            'data' => ['event' => 'submission_review', 'challenge_title' => 'Old task', 'decision' => 'accepted', 'score' => 4, 'url' => '/challenges'],
        ]);
        $user->notifications()->create([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'type' => 'App\\Notifications\\SubmissionReviewNotification',
            'data' => ['event' => 'submission_review'],
        ]);

        $this->actingAs($user)->get(route('notifications.index'))->assertOk()->assertSee('Old task');
    }

    public function test_settings_control_registration_announcement_and_publishing(): void
    {
        $this->actingAs($this->userWith('administrator'))->put(route('admin.settings.update'), [
            'contact_email' => 'team@example.com', 'announcement_uz' => 'Texnik ishlar <b>',
            'registration_enabled' => '0', 'auto_publish_challenges' => '1',
        ])->assertSessionHasNoErrors();

        $expert = $this->userWith('expert');
        $challenge = Challenge::create([
            'category_id' => ChallengeCategory::value('id'), 'author_id' => $expert->id, 'title' => 'T', 'slug' => 'avto',
            'summary' => 'S', 'instructions' => 'I', 'difficulty' => 'beginner', 'format' => 'independent', 'status' => 'draft',
        ]);
        // A task without a language template and tests cannot be sent for review.
        $this->actingAs($expert)->post(route('challenge-management.submit-review', $challenge))->assertSessionHasErrors('content');
        $this->assertSame('draft', $challenge->fresh()->status);

        $challenge->languages()->create(['language' => 'php', 'starter_code' => 'function f() {}', 'driver_code' => '{{USER_CODE}}']);
        $challenge->tests()->create(['input' => '1', 'expected_output' => '1', 'is_sample' => true, 'position' => 1]);
        $this->post(route('challenge-management.submit-review', $challenge))->assertRedirect();
        $this->assertSame('published', $challenge->fresh()->status);

        $this->post(route('logout'));
        $this->get(route('register'))->assertForbidden();
        $this->post(route('register'), [])->assertForbidden();
        $this->get(route('pages.contact'))->assertSee('team@example.com');
        $this->get('/')->assertSee('Texnik ishlar &lt;b&gt;', false);
        $this->assertSame('0', Setting::read('registration_enabled'));
    }

    public function test_translation_can_be_overridden_and_restored(): void
    {
        $original = trans('ui.forum_title', [], 'uz');
        $this->actingAs($this->userWith('administrator'));

        $this->put(route('admin.translations.update'), ['locale' => 'uz', 'key' => 'forum_title', 'value' => 'Yangi forum nomi']);
        $this->get(route('forum.index'))->assertSee('Yangi forum nomi');

        $this->put(route('admin.translations.update'), ['locale' => 'uz', 'key' => 'forum_title', 'value' => '']);
        $this->get(route('forum.index'))->assertSee($original);
        $this->put(route('admin.translations.update'), ['locale' => 'uz', 'key' => 'no_such_key', 'value' => 'x'])->assertNotFound();
    }

    private function userWith(string $role): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('slug', $role)->value('id'));

        return $user;
    }
}
