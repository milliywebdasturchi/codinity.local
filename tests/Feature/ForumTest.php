<?php

namespace Tests\Feature;

use App\Models\ForumCategory;
use App\Models\ForumTopic;
use App\Models\Role;
use App\Models\User;
use App\Notifications\ForumReplyNotification;
use Database\Seeders\ForumCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ForumTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ForumCategorySeeder::class);
    }

    public function test_ordinary_member_cannot_open_a_topic(): void
    {
        $this->actingAs(User::factory()->create());
        $this->get(route('forum.create'))->assertForbidden();
        $this->post(route('forum.store'), [
            'category_id' => ForumCategory::first()->id, 'title' => 'Savol', 'body' => 'Savol matni',
        ])->assertForbidden();
        $this->get(route('forum.index'))->assertDontSee(route('forum.create'));
        $this->assertDatabaseCount('forum_topics', 0);
    }

    public function test_member_with_enough_xp_can_open_a_topic(): void
    {
        $member = User::factory()->create(['active_days' => 0]);
        $member->forceFill(['active_days' => 1998])->save();
        // 1998 days plus today's visit is 1999 XP: still one short.
        $this->actingAs($member)->get(route('forum.create'))->assertForbidden();

        $member->forceFill(['active_days' => 2000])->save();
        $this->get(route('forum.create'))->assertOk();
        $this->assertFalse($member->hasPermission('challenges.create'));
    }

    public function test_expert_creates_topic_and_content_is_escaped(): void
    {
        $expert = User::factory()->create();
        $expert->roles()->attach(Role::firstOrCreate(['slug' => 'expert'], ['name' => 'Expert']));

        $this->actingAs($expert)->post(route('forum.store'), [
            'category_id' => ForumCategory::first()->id,
            'title' => 'Eloquent savoli',
            'body' => '<script>alert(1)</script> qanday ishlaydi?',
            'tags' => 'laravel, php',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $topic = ForumTopic::sole();
        $this->assertSame(['laravel', 'php'], $topic->tags);
        $this->get(route('forum.show', $topic))->assertOk()->assertDontSee('<script>alert(1)</script>', false);
        $this->get(route('forum.index', ['q' => 'laravel']))->assertOk()->assertSee('Eloquent savoli');
    }

    public function test_reply_notifies_author_and_only_author_marks_it_helpful(): void
    {
        Notification::fake();
        [$topic, $author] = $this->topic();
        $member = User::factory()->create();

        $this->actingAs($member)->post(route('forum.reply', $topic), ['body' => 'Mana javob'])->assertRedirect();
        Notification::assertSentTo($author, ForumReplyNotification::class);
        Notification::assertNotSentTo($member, ForumReplyNotification::class);

        $reply = $topic->replies()->sole();
        $this->post(route('forum.replies.comment', $reply), ['comment' => 'Izoh'])->assertRedirect();
        $this->post(route('forum.replies.helpful', $reply))->assertForbidden();
        $this->actingAs($author)->post(route('forum.replies.helpful', $reply))->assertRedirect();
        $this->assertSame($reply->id, $topic->fresh()->helpful_reply_id);
        $this->get(route('forum.show', $topic))->assertOk()->assertSee('Izoh');
    }

    public function test_only_moderator_can_moderate_and_actions_are_audited(): void
    {
        [$topic] = $this->topic();
        $member = User::factory()->create();
        $moderator = User::factory()->create();
        $moderator->roles()->attach(Role::firstOrCreate(['slug' => 'moderator'], ['name' => 'Moderator']));

        $this->actingAs($member)->post(route('forum.report', $topic), ['reason' => 'Bu spam mavzu'])->assertRedirect();
        $this->post(route('forum.report', $topic), ['reason' => 'Yana shikoyat'])->assertRedirect();
        $this->assertDatabaseCount('reports', 1);
        $this->post(route('forum.toggle-hidden', $topic))->assertForbidden();
        $this->get(route('forum.reports'))->assertForbidden();

        $this->actingAs($moderator)->get(route('forum.reports'))->assertOk()->assertSee('Bu spam mavzu');
        $this->post(route('forum.toggle-hidden', $topic))->assertRedirect();
        $this->assertDatabaseHas('audit_logs', ['action' => 'topic.hide', 'user_id' => $moderator->id]);

        $this->actingAs($member)->get(route('forum.show', $topic))->assertNotFound();
        $this->post(route('forum.reply', $topic), ['body' => 'Javob'])->assertForbidden();

        $this->actingAs($moderator)->delete(route('forum.destroy', $topic))->assertRedirect();
        $this->assertSoftDeleted($topic);
        $this->get(route('forum.reports'))->assertOk();
    }

    public function test_closed_topic_rejects_replies_and_guest_cannot_post(): void
    {
        [$topic] = $this->topic();
        $this->post(route('forum.reply', $topic), ['body' => 'Javob'])->assertRedirect(route('login'));

        $topic->update(['is_closed' => true]);
        $this->actingAs(User::factory()->create())
            ->post(route('forum.reply', $topic), ['body' => 'Javob'])->assertForbidden();
        $this->assertDatabaseCount('forum_replies', 0);
    }

    private function topic(): array
    {
        $author = User::factory()->create();
        $topic = ForumTopic::create([
            'category_id' => ForumCategory::first()->id,
            'author_id' => $author->id,
            'title' => 'Test mavzu',
            'slug' => 'test-mavzu',
            'body' => 'Test mavzu matni',
            'tags' => [],
            'last_activity_at' => now(),
        ]);

        return [$topic, $author];
    }
}
