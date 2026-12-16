<?php

namespace Tests\Feature;

use App\Models\ForumCategory;
use App\Models\ForumTopic;
use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use App\Services\XpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class XpTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $slug): User
    {
        $user = User::factory()->create(['username' => $slug.'_'.uniqid()]);
        $user->roles()->attach(Role::firstOrCreate(['slug' => $slug], ['name' => ucfirst($slug)]));

        return $user;
    }

    private function xp(User $user): int
    {
        return app(XpService::class)->summary($user)['total'];
    }

    public function test_developer_level_follows_xp_and_cannot_be_chosen(): void
    {
        $user = $this->userWithRole('member');

        foreach ([0 => 'beginner', 249 => 'beginner', 250 => 'junior', 500 => 'middle', 1000 => 'senior', 1999 => 'senior', 2000 => 'expert'] as $xp => $level) {
            $user->forceFill(['active_days' => $xp])->save();
            $this->assertSame($level, app(XpService::class)->summary($user)['level'], $xp.' XP');
        }

        $user->forceFill(['active_days' => 0])->save();
        $this->actingAs($user)->put(route('profile.update'), [
            'first_name' => 'A', 'last_name' => 'B', 'username' => $user->username,
            'is_public' => 1, 'level' => 'expert',
        ])->assertSessionHasNoErrors();
        $this->get(route('profiles.show', $user->username))->assertOk()->assertSee(__('ui.level_beginner'));
    }
    public function test_forum_answers_and_helpful_marks_earn_xp_once_per_topic(): void
    {
        $author = $this->userWithRole('member');
        $helper = $this->userWithRole('member');
        $category = ForumCategory::firstOrCreate(['slug' => 'backend'], ['name_uz' => 'Backend', 'name_ru' => 'Backend', 'is_active' => true]);
        $topic = ForumTopic::create([
            'category_id' => $category->id, 'author_id' => $author->id, 'title' => 'Question',
            'slug' => 'question', 'body' => 'Body', 'tags' => [], 'last_activity_at' => now(),
        ]);

        $reply = $topic->replies()->create(['author_id' => $helper->id, 'body' => 'First']);
        $topic->replies()->create(['author_id' => $helper->id, 'body' => 'Second']);
        $topic->replies()->create(['author_id' => $author->id, 'body' => 'Own topic']);

        $this->assertSame(5, $this->xp($helper));
        $this->assertSame(0, $this->xp($author));

        $topic->update(['helpful_reply_id' => $reply->id]);
        $this->assertSame(15, $this->xp($helper));

        $topic->update(['helpful_reply_id' => null]);
        $this->assertSame(5, $this->xp($helper));
    }

    public function test_recognised_project_work_earns_xp_and_cannot_be_self_awarded(): void
    {
        $owner = $this->userWithRole('member');
        $member = $this->userWithRole('member');
        $project = Project::create([
            'author_id' => $owner->id, 'title' => 'Team', 'slug' => 'team', 'summary' => 'S', 'goal' => 'G',
            'description' => 'D', 'type' => 'open_source', 'difficulty' => 'junior', 'max_participants' => 5, 'status' => 'open',
        ]);
        $project->members()->attach($member->id, ['joined_at' => now()]);
        $route = route('projects.members.recognize', [$project, $member]);

        $this->actingAs($member)->post($route)->assertForbidden();
        $this->actingAs($owner)->post($route)->assertRedirect();
        // 50 for the recognition plus 1 for today's visit.
        $this->assertSame(51, $this->xp($member));
        $this->get(route('projects.show', $project))->assertSee(__('ui.recognized_member'));

        $this->post($route);
        $this->assertSame(1, $this->xp($member));
    }

    public function test_daily_xp_is_given_once_per_day(): void
    {
        $user = $this->userWithRole('member');
        $this->actingAs($user)->get(route('dashboard'));
        $this->get(route('dashboard'));
        $this->assertSame(1, $this->xp($user));

        $this->travel(1)->days();
        $this->actingAs($user->fresh())->get(route('dashboard'));
        $this->assertSame(2, $this->xp($user));
    }
}
