<?php

namespace Database\Seeders;

use App\Models\Challenge;
use App\Models\ChallengeCategory;
use App\Models\ForumCategory;
use App\Models\ForumTopic;
use App\Models\InterviewCategory;
use App\Models\InterviewQuestion;
use App\Models\LearningCategory;
use App\Models\LearningMaterial;
use App\Models\Plan;
use App\Models\Project;
use App\Models\Role;
use App\Models\Technology;
use App\Models\User;
use App\Services\AchievementService;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Local demo accounts and sample content. Not part of DatabaseSeeder.
 * Run: php artisan db:seed --class=DemoSeeder
 */
class DemoSeeder extends Seeder
{
    // Public, throw-away password for local demo accounts only.
    private const PASSWORD = 'Demo-Pass-2026';

    public function run(): void
    {
        if (app()->isProduction() || ! config('app.debug')) {
            throw new RuntimeException('DemoSeeder is for local development only.');
        }

        $this->call(DatabaseSeeder::class);

        $users = [];
        foreach ([
            'member' => ['Malika', 'Karimova', ['member']],
            'expert' => ['Eldor', 'Rahimov', ['member', 'expert']],
            'moderator' => ['Madina', 'Yusupova', ['member', 'moderator']],
            'premium' => ['Parviz', 'Aliyev', ['member', 'premium_member']],
            'admin' => ['Aziz', 'Nazarov', ['member', 'administrator']],
        ] as $key => [$first, $last, $roles]) {
            $user = User::updateOrCreate(['email' => $key.'@codinity.test'], [
                'first_name' => $first,
                'last_name' => $last,
                'name' => $first.' '.$last,
                'username' => 'demo_'.$key,
                'password' => self::PASSWORD,
            ]);
            $user->forceFill(['email_verified_at' => now(), 'blocked_at' => null])->save();
            $user->profile()->firstOrCreate([], ['bio' => 'Demo akkaunt.', 'location' => 'Toshkent', 'level' => 'junior']);
            $user->roles()->sync(Role::whereIn('slug', $roles)->pluck('id'));
            $user->technologies()->sync(Technology::limit(3)->pluck('id'));
            $users[$key] = $user;
        }

        $technologies = Technology::limit(3)->pluck('id');

        // Algorithmic problems for the code editor (idempotent).
        $this->call(AlgorithmicChallengeSeeder::class);

        // The demo member has already solved the first problem.
        $solved = Challenge::where('slug', 'sum-of-even-numbers')->first();
        if ($solved) {
            $participant = $users['member']->challengeParticipations()->firstOrCreate(
                ['challenge_id' => $solved->id],
                ['status' => 'accepted', 'started_at' => now(), 'completed_at' => now()]
            );
            $total = $solved->tests()->count();
            $participant->submissions()->firstOrCreate(['version' => 1], [
                'language' => 'php',
                'code' => "function sumEven(\$nums) {\n    \$sum = 0;\n    foreach (\$nums as \$n) {\n        if (\$n % 2 === 0) {\n            \$sum += \$n;\n        }\n    }\n    return \$sum;\n}\n",
                'status' => 'accepted',
                'passed_tests' => $total,
                'total_tests' => $total,
                'runtime_ms' => 24,
                'memory_kb' => 9000,
                'submitted_at' => now(),
            ]);
        }
        $project = Project::updateOrCreate(['slug' => 'demo-study-planner'], [
            'author_id' => $users['premium']->id,
            'title' => 'O‘quv rejalashtiruvchi',
            'summary' => 'Dasturchilar uchun haftalik reja tuzadigan ilova.',
            'description' => 'Jamoa bo‘lib kichik veb-ilova yaratamiz.',
            'goal' => 'Jamoada ishlash tajribasini oshirish.',
            'difficulty' => 'junior',
            'type' => 'team',
            'max_participants' => 4,
            'required_roles' => ['frontend', 'backend'],
            'status' => 'open',
        ]);
        $project->technologies()->sync($technologies);
        $project->members()->syncWithoutDetaching([$users['premium']->id => ['joined_at' => now()]]);
        $project->applications()->firstOrCreate(['user_id' => $users['member']->id], ['requested_role' => 'frontend']);

        LearningMaterial::updateOrCreate(['slug' => 'demo-git-basics'], [
            'category_id' => LearningCategory::value('id'),
            'author_id' => $users['expert']->id,
            'title' => 'Git asoslari: branch va pull request',
            'summary' => 'Jamoada Git bilan ishlashning birinchi qadamlari.',
            'content' => "Branch yarating, o‘zgarishlarni commit qiling va pull request oching.",
            'type' => 'guide',
            'language' => 'uz',
            'level' => 'beginner',
            'tags' => ['git'],
            'status' => 'published',
            'published_at' => now(),
        ]);

        InterviewQuestion::updateOrCreate(['slug' => 'demo-rest'], [
            'category_id' => InterviewCategory::value('id'),
            'author_id' => $users['expert']->id,
            'question' => 'REST API’da PUT va PATCH farqi nimada?',
            'answer' => 'PUT resursni to‘liq almashtiradi, PATCH qisman yangilaydi.',
            'difficulty' => 'junior',
            'tags' => ['api'],
            'status' => 'published',
            'published_at' => now(),
        ]);

        $topic = ForumTopic::updateOrCreate(['slug' => 'demo-first-question'], [
            'category_id' => ForumCategory::value('id'),
            'author_id' => $users['member']->id,
            'title' => 'Laravel’ni qayerdan o‘rganishni boshlay?',
            'body' => 'PHP asoslarini bilaman. Keyingi qadam sifatida nimani tavsiya qilasiz?',
            'tags' => ['laravel'],
            'last_activity_at' => now(),
        ]);
        $reply = $topic->replies()->firstOrCreate(
            ['author_id' => $users['expert']->id],
            ['body' => 'Rasmiy hujjatlardan boshlang va kichik CRUD loyiha qiling.']
        );
        $topic->update(['helpful_reply_id' => $reply->id]);

        Plan::where('slug', 'premium')->update(['is_active' => true, 'price' => 49000]);

        foreach ($users as $user) {
            app(AchievementService::class)->sync($user);
        }
    }
}
