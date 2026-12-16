<?php

namespace Tests\Feature;

use App\Models\Challenge;
use App\Models\ChallengeCategory;
use App\Models\Plan;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_subscription_grants_premium_until_it_expires_or_is_cancelled(): void
    {
        $admin = $this->admin();
        $member = User::factory()->create();
        $premium = Plan::where('slug', 'premium')->sole();

        $this->actingAs($admin)->post(route('admin.subscriptions.grant', $member), ['plan_id' => $premium->id])
            ->assertSessionHasErrors('plan_id');
        $premium->update(['is_active' => true]);
        $this->post(route('admin.subscriptions.grant', $member), ['plan_id' => $premium->id, 'ends_on' => now()->addDays(3)->toDateString()])
            ->assertSessionHasNoErrors();
        $this->assertTrue($member->hasPremiumAccess());
        $this->get(route('admin.users.edit', $member))->assertOk();

        $this->travel(5)->days();
        $this->assertFalse($member->hasPremiumAccess());
        $this->travelBack();

        $this->delete(route('admin.subscriptions.cancel', $member))->assertRedirect();
        $this->assertFalse($member->hasPremiumAccess());
        $this->assertDatabaseHas('audit_logs', ['action' => 'subscription.cancel']);
    }

    public function test_free_plan_limit_blocks_only_new_participation(): void
    {
        Plan::where('slug', Plan::FREE)->update(['active_challenge_limit' => 1]);
        $member = User::factory()->create();
        [$first, $second] = [$this->challenge('first'), $this->challenge('second')];

        $this->actingAs($member)->post(route('challenges.join', $first))->assertRedirect(route('challenges.show', $first));
        $this->post(route('challenges.join', $first))->assertRedirect(route('challenges.show', $first));
        $this->post(route('challenges.join', $second))->assertRedirect(route('plans.index'));
        $this->assertDatabaseCount('challenge_participants', 1);
        $this->get(route('plans.index'))->assertOk();
    }

    public function test_admin_edits_plans_and_members_cannot(): void
    {
        $free = Plan::where('slug', Plan::FREE)->sole();
        $data = ['name_uz' => 'Bepul', 'name_ru' => 'Бесплатный', 'price' => 5000, 'grants_premium' => 1, 'is_active' => 0];

        $this->actingAs(User::factory()->create())->put(route('admin.plans.update', $free), $data)->assertForbidden();
        $this->actingAs($this->admin())->get(route('admin.plans.index'))->assertOk();
        $this->put(route('admin.plans.update', $free), $data)->assertSessionHasNoErrors();

        $free->refresh();
        $this->assertTrue($free->is_active);
        $this->assertFalse($free->grants_premium);
        $this->assertSame(0, $free->price);
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('slug', 'administrator')->value('id'));

        return $user;
    }

    private function challenge(string $slug): Challenge
    {
        return Challenge::create([
            'category_id' => ChallengeCategory::value('id'),
            'author_id' => User::factory()->create()->id,
            'title' => $slug, 'slug' => $slug, 'summary' => 'Summary', 'instructions' => 'Instructions',
            'difficulty' => 'beginner', 'format' => 'independent', 'status' => 'published',
            'is_premium' => false, 'published_at' => now(),
        ]);
    }
}
