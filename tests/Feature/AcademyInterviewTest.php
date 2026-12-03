<?php

namespace Tests\Feature;

use App\Models\InterviewCategory;
use App\Models\InterviewQuestion;
use App\Models\LearningCategory;
use App\Models\LearningMaterial;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AcademyInterviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_academy_catalog_filters_published_materials_and_hides_drafts(): void
    {
        $category = LearningCategory::create([
            'slug' => 'git',
            'name_uz' => 'Git',
            'name_ru' => 'Git',
        ]);
        $material = $this->createMaterial($category, [
            'slug' => 'git-branches',
            'title' => 'Working with Git branches',
            'language' => 'en',
            'level' => 'junior',
            'type' => 'guide',
        ]);
        $this->createMaterial($category, [
            'slug' => 'private-draft',
            'title' => 'Secret draft',
            'status' => 'draft',
        ]);

        $this->get(route('academy.index', [
            'category' => 'git',
            'language' => 'en',
            'level' => 'junior',
            'type' => 'guide',
        ]))
            ->assertOk()
            ->assertSee($material->title)
            ->assertDontSee('Secret draft');

        $this->get(route('academy.show', $material))
            ->assertOk()
            ->assertSee($material->content);
        $this->get(route('academy.index', ['q' => 'practical']))
            ->assertOk()
            ->assertSee($material->title);
        $this->get(route('academy.show', 'private-draft'))->assertNotFound();
    }

    public function test_interview_catalog_filters_questions_and_displays_explanation(): void
    {
        $category = InterviewCategory::create([
            'slug' => 'php',
            'name_uz' => 'PHP',
            'name_ru' => 'PHP',
        ]);
        $question = $this->createQuestion($category, [
            'slug' => 'php-types',
            'question' => 'How does PHP handle types?',
            'difficulty' => 'junior',
            'explanation' => 'PHP supports both dynamic and declared types.',
        ]);
        $this->createQuestion($category, [
            'slug' => 'senior-only',
            'question' => 'A senior-only draft',
            'status' => 'draft',
        ]);

        $this->get(route('interview.index', ['category' => 'php', 'difficulty' => 'junior']))
            ->assertOk()
            ->assertSee($question->question)
            ->assertDontSee('A senior-only draft');

        $this->get(route('interview.show', $question))
            ->assertOk()
            ->assertSee($question->answer)
            ->assertSee($question->explanation);
    }

    public function test_members_can_bookmark_both_content_types_and_manage_own_saved_items(): void
    {
        $learningCategory = LearningCategory::create([
            'slug' => 'github',
            'name_uz' => 'GitHub',
            'name_ru' => 'GitHub',
        ]);
        $interviewCategory = InterviewCategory::create([
            'slug' => 'sql',
            'name_uz' => 'SQL',
            'name_ru' => 'SQL',
        ]);
        $material = $this->createMaterial($learningCategory, ['title' => 'Useful GitHub guide']);
        $question = $this->createQuestion($interviewCategory, ['question' => 'What is a SQL index?']);
        $member = User::factory()->create();

        $this->actingAs($member)
            ->post(route('academy.bookmark', $material))
            ->assertRedirect();
        $this->post(route('academy.bookmark', $material))->assertRedirect();
        $this->post(route('interview.bookmark', $question))->assertRedirect();

        $this->assertDatabaseCount('bookmarks', 2);
        $this->get(route('bookmarks.index'))
            ->assertOk()
            ->assertSee('Useful GitHub guide')
            ->assertSee('What is a SQL index?');

        $this->delete(route('academy.unbookmark', $material))->assertRedirect();
        $this->assertDatabaseCount('bookmarks', 1);

        $otherMember = User::factory()->create();
        $this->actingAs($otherMember)
            ->get(route('bookmarks.index'))
            ->assertOk()
            ->assertDontSee('What is a SQL index?');
    }

    public function test_experts_manage_their_content_and_cannot_edit_another_experts_content(): void
    {
        $this->seed(RoleSeeder::class);
        $category = LearningCategory::create([
            'slug' => 'portfolio',
            'name_uz' => 'Portfolio',
            'name_ru' => 'Портфолио',
        ]);
        $expert = User::factory()->create();
        $expert->roles()->attach(Role::where('slug', 'expert')->firstOrFail());
        $otherExpert = User::factory()->create();
        $otherExpert->roles()->attach(Role::where('slug', 'expert')->firstOrFail());
        $member = User::factory()->create();
        $material = $this->createMaterial($category, ['author_id' => $otherExpert->id]);

        $this->actingAs($member)
            ->get(route('academy-management.index'))
            ->assertForbidden();

        $this->actingAs($expert)
            ->get(route('academy-management.create'))
            ->assertOk()
            ->assertSee(__('ui.create_learning_material'));
        $this->get(route('academy-management.edit', $material))->assertForbidden();
        $otherQuestionCategory = InterviewCategory::create([
            'slug' => 'oop',
            'name_uz' => 'OOP',
            'name_ru' => 'ООП',
        ]);
        $otherQuestion = $this->createQuestion($otherQuestionCategory, [
            'author_id' => $otherExpert->id,
            'slug' => 'other-expert-question',
        ]);
        $this->get(route('interview-management.edit', $otherQuestion))->assertForbidden();

        $this->post(route('academy-management.store'), [
            'category_id' => $category->id,
            'title' => 'A Git portfolio guide',
            'slug' => 'a-git-portfolio-guide',
            'summary' => 'Prepare a portfolio with Git.',
            'content' => 'Write a clear README and present project history.',
            'type' => 'article',
            'language' => 'uz',
            'level' => 'beginner',
            'tags' => 'git, portfolio',
            'status' => 'published',
        ])->assertRedirect();

        $created = LearningMaterial::where('slug', 'a-git-portfolio-guide')->firstOrFail();
        $this->assertSame($expert->id, $created->author_id);
        $this->assertSame(['git', 'portfolio'], $created->tags);
        $this->assertNotNull($created->published_at);
        $this->get(route('academy-management.edit', $created))->assertOk();

        $questionCategory = InterviewCategory::create([
            'slug' => 'laravel',
            'name_uz' => 'Laravel',
            'name_ru' => 'Laravel',
        ]);
        $this->get(route('interview-management.create'))->assertOk();
        $this->post(route('interview-management.store'), [
            'category_id' => $questionCategory->id,
            'slug' => 'laravel-service-container',
            'question' => 'What is Laravel service container?',
            'answer' => 'It resolves class dependencies and manages bindings.',
            'explanation' => 'The container supports dependency injection.',
            'difficulty' => 'middle',
            'tags' => 'laravel, dependency-injection',
            'status' => 'published',
        ])->assertRedirect();
        $createdQuestion = InterviewQuestion::where('slug', 'laravel-service-container')->firstOrFail();
        $this->assertSame($expert->id, $createdQuestion->author_id);
        $this->assertSame(['laravel', 'dependency-injection'], $createdQuestion->tags);

        $this->post(route('interview-management.archive', $createdQuestion))->assertRedirect();
        $this->assertSame('archived', $createdQuestion->fresh()->status);
    }

    private function createMaterial(LearningCategory $category, array $overrides = []): LearningMaterial
    {
        return LearningMaterial::create(array_merge([
            'category_id' => $category->id,
            'author_id' => User::factory()->create()->id,
            'title' => 'Git teamwork guide',
            'slug' => 'git-teamwork-guide',
            'summary' => 'A practical guide to collaborative Git.',
            'content' => 'Use branches and pull requests.',
            'type' => 'article',
            'language' => 'uz',
            'level' => 'beginner',
            'tags' => ['git'],
            'status' => 'published',
            'published_at' => now(),
        ], $overrides));
    }

    private function createQuestion(InterviewCategory $category, array $overrides = []): InterviewQuestion
    {
        return InterviewQuestion::create(array_merge([
            'category_id' => $category->id,
            'author_id' => User::factory()->create()->id,
            'slug' => 'sql-index-basics',
            'question' => 'What is a database index?',
            'answer' => 'An index helps retrieve rows efficiently.',
            'explanation' => 'It stores searchable values and row references.',
            'difficulty' => 'beginner',
            'tags' => ['sql'],
            'status' => 'published',
            'published_at' => now(),
        ], $overrides));
    }
}
