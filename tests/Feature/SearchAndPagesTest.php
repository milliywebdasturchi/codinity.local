<?php

namespace Tests\Feature;

use App\Models\Challenge;
use App\Models\ChallengeCategory;
use App\Models\ForumCategory;
use App\Models\ForumTopic;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchAndPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_suggest_returns_grouped_visible_results_only(): void
    {
        $visible = $this->user('Qidiruv Ochiq', 'ochiq');
        $this->user('Qidiruv Yopiq', 'yopiq')->profile()->create(['is_public' => false]);
        $this->user('Qidiruv Blok', 'blok')->forceFill(['blocked_at' => now()])->save();

        $category = ForumCategory::create(['slug' => 'general', 'name_uz' => 'Umumiy', 'name_ru' => 'Общее']);
        foreach (['Qidiruv mavzusi' => false, 'Qidiruv yashirin' => true] as $title => $hidden) {
            ForumTopic::create([
                'category_id' => $category->id, 'author_id' => $visible->id, 'title' => $title,
                'slug' => md5($title), 'body' => 'Matn', 'is_hidden' => $hidden, 'last_activity_at' => now(),
            ]);
        }

        $challengeCategory = ChallengeCategory::create(['slug' => 'backend', 'name_uz' => 'Backend', 'name_ru' => 'Бэкенд']);
        foreach (['published' => 'Qidiruv masalasi', 'draft' => 'Qidiruv qoralama'] as $status => $title) {
            Challenge::create([
                'category_id' => $challengeCategory->id, 'author_id' => $visible->id, 'title' => $title,
                'slug' => md5($title), 'summary' => 'Tavsif', 'instructions' => 'x', 'evaluation_criteria' => 'x',
                'difficulty' => 'beginner', 'estimated_hours' => 1, 'format' => 'independent',
                'status' => $status, 'is_premium' => false, 'published_at' => now(),
            ]);
        }

        $response = $this->getJson(route('search.suggest', ['q' => 'Qidiruv']))->assertOk()
            ->assertJsonPath('q', 'Qidiruv')
            ->assertJsonFragment(['title' => 'Qidiruv Ochiq', 'subtitle' => '@ochiq', 'type' => 'users'])
            ->assertJsonFragment(['title' => 'Qidiruv mavzusi', 'type' => 'topics'])
            ->assertJsonFragment(['title' => 'Qidiruv masalasi', 'type' => 'challenges']);

        $types = collect($response->json('groups'))->pluck('type')->all();
        $this->assertSame(['challenges', 'topics', 'users'], $types);
        $this->assertNotEmpty($response->json('groups.0.label'));
        $this->assertNotEmpty($response->json('groups.0.items.0.url'));

        $body = $response->getContent();
        foreach (['Qidiruv Yopiq', 'Qidiruv Blok', 'Qidiruv yashirin', 'Qidiruv qoralama'] as $hidden) {
            $this->assertStringNotContainsString($hidden, $body);
        }
    }

    public function test_suggest_limits_each_type_to_five_results(): void
    {
        foreach (range(1, 8) as $i) {
            $this->user('Limitchi '.$i, 'limitchi'.$i);
        }

        $this->getJson(route('search.suggest', ['q' => 'Limitchi']))->assertOk()
            ->assertJsonCount(5, 'groups.0.items');
    }

    public function test_suggest_treats_percent_and_underscore_as_literal_characters(): void
    {
        $this->user('Oddiy Dasturchi', 'oddiydasturchi');
        $this->user('Belgili 50%_ism!', 'belgili');

        // Wildcards alone must not match everything.
        $this->getJson(route('search.suggest', ['q' => '%%']))->assertOk()->assertJsonPath('groups', []);
        $this->getJson(route('search.suggest', ['q' => '__']))->assertOk()->assertJsonPath('groups', []);
        $this->getJson(route('search.suggest', ['q' => 'Od_iy']))->assertOk()->assertJsonPath('groups', []);

        // The literal characters still find the record that contains them.
        $this->getJson(route('search.suggest', ['q' => '50%_ism!']))->assertOk()
            ->assertJsonCount(1, 'groups.0.items')
            ->assertJsonPath('groups.0.items.0.title', 'Belgili 50%_ism!');
    }

    public function test_suggest_needs_at_least_two_characters_and_caps_length(): void
    {
        $this->user('Qidiruv Ochiq', 'ochiq');

        $this->getJson(route('search.suggest', ['q' => 'Q']))->assertOk()->assertExactJson(['q' => 'Q', 'groups' => []]);
        $this->getJson(route('search.suggest'))->assertOk()->assertExactJson(['q' => '', 'groups' => []]);
        $this->getJson(route('search.suggest', ['q' => str_repeat('a', 101)]))->assertStatus(422);
    }

    public function test_suggest_is_throttled(): void
    {
        for ($i = 0; $i < 60; $i++) {
            $this->getJson(route('search.suggest', ['q' => 'ab']))->assertOk();
        }

        $this->getJson(route('search.suggest', ['q' => 'ab']))->assertStatus(429);
    }

    public function test_old_search_page_redirects_home(): void
    {
        $this->get('/search?q=fib')->assertStatus(301)->assertRedirect('/');
    }

    public function test_navbar_has_search_modal_and_globe_with_single_language_item(): void
    {
        $this->withSession(['locale' => 'uz'])->get(route('challenges.index'))->assertOk()
            ->assertSee('id="search-modal"', false)
            ->assertSee('data-search-open', false)
            ->assertSee('data-locale-menu', false)
            ->assertSee(route('locale.update', 'ru'), false)
            ->assertSee('Русский')
            ->assertDontSee(route('locale.update', 'uz'), false)
            ->assertDontSee("O'zbekcha");

        $this->withSession(['locale' => 'ru'])->get(route('challenges.index'))->assertOk()
            ->assertSee(route('locale.update', 'uz'), false)
            ->assertSee("O'zbekcha")
            ->assertDontSee(route('locale.update', 'ru'), false)
            ->assertDontSee('Русский');
    }

    public function test_staff_header_has_search_button_and_globe(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $admin = User::factory()->create();
        $admin->roles()->attach(\App\Models\Role::where('slug', 'administrator')->value('id'));

        $this->actingAs($admin)->withSession(['locale' => 'uz'])->get(route('admin.reports'))->assertOk()
            ->assertSee('data-search-open', false)
            ->assertSee('Ctrl K')
            ->assertSee('data-locale-menu', false)
            ->assertSee('Русский');
    }

    public function test_static_pages_render_in_both_languages(): void
    {
        foreach (['uz', 'ru'] as $locale) {
            foreach (['about', 'faq', 'contact', 'terms', 'privacy'] as $page) {
                $this->withSession(['locale' => $locale])->get(route('pages.'.$page))
                    ->assertOk()->assertSee(trans('pages.'.$page.'.title', [], $locale));
            }
        }
    }

    private function user(string $name, string $username): User
    {
        return User::factory()->create(['name' => $name, 'username' => $username]);
    }
}
