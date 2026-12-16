<?php

namespace Tests\Feature;

use App\Models\ForumCategory;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_only_administrators_can_open_the_panel(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->get(route('admin.dashboard'))->assertForbidden();

        $admin = $this->admin();
        foreach ([route('admin.dashboard'), route('admin.users.index', ['q' => 'a', 'state' => 'active']), route('admin.users.edit', $admin), route('admin.audit')] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
        foreach (['challenge', 'learning', 'interview', 'forum'] as $type) {
            $this->get(route('admin.categories.index', $type))->assertOk();
        }
        $this->get('/admin/categories/unknown')->assertNotFound();
    }

    public function test_blocked_user_is_logged_out_and_action_is_audited(): void
    {
        $admin = $this->admin();
        $member = User::factory()->create();

        $this->actingAs($admin)->post(route('admin.users.toggle-block', $member))->assertRedirect();
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.block', 'subject_id' => $member->id]);
        // The journal must also render once it actually has entries.
        $this->get(route('admin.audit'))->assertOk()->assertSee('user.block');
        $this->post(route('admin.users.toggle-block', $admin))->assertForbidden();

        $this->actingAs($member->fresh())->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();

        $this->post(route('login'), ['email' => $member->email, 'password' => 'password']);
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_admin_manages_roles_but_cannot_demote_self(): void
    {
        $admin = $this->admin();
        $member = User::factory()->create();
        $expert = \App\Models\Role::where('slug', 'expert')->value('id');

        $this->actingAs($admin)->put(route('admin.users.update', $member), [
            'name' => $member->name, 'email' => $member->email, 'role_ids' => [$expert],
        ])->assertSessionHasNoErrors();
        $this->assertTrue($member->hasRole('expert'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.roles']);

        $this->put(route('admin.users.update', $admin), [
            'name' => $admin->name, 'email' => $admin->email, 'role_ids' => [$expert],
        ])->assertSessionHasErrors('role_ids');
        $this->assertTrue($admin->hasRole('administrator'));
    }

    public function test_admin_manages_categories(): void
    {
        $this->actingAs($this->admin())->post(route('admin.categories.store', 'forum'), [
            'slug' => 'security', 'name_uz' => 'Xavfsizlik', 'name_ru' => 'Безопасность',
        ])->assertSessionHasNoErrors();

        $category = ForumCategory::where('slug', 'security')->sole();
        $this->put(route('admin.categories.update', ['forum', $category->id]), [
            'name_uz' => 'Xavfsizlik', 'name_ru' => 'Безопасность', 'is_active' => 0,
        ])->assertSessionHasNoErrors();
        $this->assertFalse($category->fresh()->is_active);
    }

    public function test_make_admin_command_requires_a_verified_user(): void
    {
        $unverified = User::factory()->unverified()->create();
        $this->artisan('codinity:make-admin', ['email' => $unverified->email])->assertFailed();

        $user = User::factory()->create();
        $this->artisan('codinity:make-admin', ['email' => $user->email])->assertSuccessful();
        $this->assertTrue($user->hasRole('administrator'));
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $this->artisan('codinity:make-admin', ['email' => $user->email]);

        return $user;
    }
}
