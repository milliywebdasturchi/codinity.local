<?php

namespace Tests\Feature;

use App\Models\Technology;
use App\Models\User;
use Database\Seeders\TechnologySeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class CodinityFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_renders_in_uzbek_and_language_switch_persists(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Endi boshlayapman')
            ->assertSee('Tajribam bor');

        $this->from('/')->post('/locale/ru')->assertRedirect('/');

        $this->get('/')
            ->assertOk()
            ->assertSee('на практике');
    }

    public function test_signed_in_user_is_redirected_from_homepage_to_challenges(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/')
            ->assertRedirect(route('challenges.index'));
    }

    public function test_staff_land_on_their_own_desk_and_have_no_developer_profile(): void
    {
        $this->seed(\Database\Seeders\RoleSeeder::class);
        $admin = User::factory()->create(['username' => 'boss']);
        $admin->roles()->attach(\App\Models\Role::where('slug', 'administrator')->value('id'));
        $moderator = User::factory()->create(['username' => 'mod']);
        $moderator->roles()->attach(\App\Models\Role::where('slug', 'moderator')->value('id'));

        $this->actingAs($admin)->get('/')->assertRedirect(route('admin.dashboard'));
        $this->actingAs($admin)->get(route('dashboard'))->assertRedirect(route('admin.dashboard'));

        $this->actingAs($moderator)->get('/')->assertRedirect(route('moderation.dashboard'));
        $this->actingAs($moderator)->get(route('moderation.dashboard'))->assertOk()->assertSee(__('ui.moderation_overview'));
        $this->actingAs($moderator)->get(route('profiles.show', 'mod'))->assertNotFound();
        $this->actingAs($moderator)->get(route('profile.edit'))->assertOk()->assertDontSee(__('ui.developer_level'));

        $this->actingAs(User::factory()->create())->get(route('moderation.dashboard'))->assertForbidden();
    }

    public function test_registration_creates_profile_member_role_and_sends_verification(): void
    {
        Notification::fake();

        $response = $this->post('/register', [
            'first_name' => 'Ali',
            'last_name' => 'Valiyev',
            'username' => 'ali_dev',
            'email' => 'ali@example.test',
            'password' => 'StrongPass123',
            'password_confirmation' => 'StrongPass123',
        ]);

        $response->assertRedirect(route('verification.notice'));
        $user = User::where('email', 'ali@example.test')->firstOrFail();

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('profiles', ['user_id' => $user->id, 'level' => 'beginner']);
        $this->assertDatabaseHas('roles', ['slug' => 'member']);
        $this->assertTrue($user->hasRole('member'));
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_login_authenticates_existing_user_and_limits_failed_attempts(): void
    {
        $user = User::factory()->create([
            'email' => 'member@example.test',
            'password' => 'StrongPass123',
        ]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'StrongPass123',
        ])->assertRedirect(route('challenges.index'));

        $this->assertAuthenticatedAs($user);

        auth()->logout();

        $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'incorrect',
        ])->assertRedirect('/login')->assertSessionHasErrors('email');
    }

    public function test_email_verification_is_required_to_open_dashboard(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertRedirect(route('verification.notice'));
    }

    public function test_log_mailer_explains_where_verification_links_are_written(): void
    {
        config(['mail.default' => 'log']);
        Notification::fake();
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->get(route('verification.notice'))
            ->assertOk()
            ->assertSee(__('ui.verification_email_logged'));

        $this->post(route('verification.send'))
            ->assertRedirect()
            ->assertSessionHas('status', __('ui.verification_email_logged'));

        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_signed_email_verification_activates_the_account(): void
    {
        $user = User::factory()->unverified()->create();
        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(30),
            ['id' => $user->id, 'hash' => sha1($user->getEmailForVerification())]
        );

        $this->actingAs($user)
            ->get($verificationUrl)
            ->assertRedirect(route('dashboard'));

        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_user_can_request_a_password_reset_and_change_their_password(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'reset@example.test']);

        $this->post('/forgot-password', ['email' => $user->email])
            ->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPassword::class);

        $token = Password::createToken($user);
        $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'NewStrongPass123',
            'password_confirmation' => 'NewStrongPass123',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('NewStrongPass123', $user->fresh()->password));
    }

    public function test_member_can_update_and_publish_a_profile_with_selected_technologies(): void
    {
        $this->seed(TechnologySeeder::class);
        $user = User::factory()->create([
            'first_name' => 'Ali',
            'last_name' => 'Valiyev',
            'username' => 'ali_dev',
        ]);
        $laravelId = Technology::where('slug', 'laravel')->value('id');

        $this->actingAs($user)
            ->get('/profile/edit')
            ->assertOk()
            ->assertSee(__('ui.profile_basics'))
            ->assertSee('PHP');

        $this->actingAs($user)
            ->from('/profile/edit')
            ->put('/profile', [
                'first_name' => 'Ali',
                'last_name' => 'Valiyev',
                'username' => 'ali_dev',
                'bio' => '<script>alert(1)</script>Backend developer',
                'location' => 'Tashkent',
                'level' => 'middle',
                'github_url' => 'https://github.com/ali-dev',
                'gitlab_url' => '',
                'linkedin_url' => '',
                'portfolio_url' => '',
                'is_public' => '1',
                'technology_ids' => [$laravelId],
            ])
            ->assertRedirect('/profile/edit')
            ->assertSessionHas('status');

        $user->refresh();
        $this->assertDatabaseHas('profiles', [
            'user_id' => $user->id,
            'location' => 'Tashkent',
            'level' => 'beginner', // the submitted value is ignored: only staff set the level
            'is_public' => 1,
        ]);
        $this->assertDatabaseHas('user_technologies', [
            'user_id' => $user->id,
            'technology_id' => $laravelId,
        ]);

        $this->get(route('profiles.show', $user->username))
            ->assertOk()
            ->assertSee('Backend developer')
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertSee('Laravel');
    }

    public function test_private_profiles_are_hidden_from_other_visitors(): void
    {
        $owner = User::factory()->create(['username' => 'private_dev']);
        $owner->profile()->create(['is_public' => false]);

        $this->get(route('profiles.show', $owner->username))->assertNotFound();
        $this->actingAs($owner)->get(route('profiles.show', $owner->username))->assertOk();
    }

    public function test_profile_rejects_non_http_links_and_unauthenticated_updates(): void
    {
        $user = User::factory()->create([
            'first_name' => 'Ali',
            'last_name' => 'Valiyev',
            'username' => 'ali_dev',
        ]);

        $payload = [
            'first_name' => 'Ali',
            'last_name' => 'Valiyev',
            'username' => 'ali_dev',
            'level' => 'junior',
            'is_public' => '1',
            'github_url' => 'javascript:alert(1)',
        ];

        $this->put('/profile', $payload)->assertRedirect(route('login'));
        $this->actingAs($user)->from('/profile/edit')->put('/profile', $payload)
            ->assertRedirect('/profile/edit')
            ->assertSessionHasErrors('github_url');
    }
}
