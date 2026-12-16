<?php

namespace Database\Seeders;

use App\Models\Achievement;
use Illuminate\Database\Seeder;

class AchievementSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['first-solution', 'accepted_challenges', 1, 'Birinchi yechim', 'Первое решение', '1 ta topshiriq qabul qilindi', 'Принято 1 задание'],
            ['five-solutions', 'accepted_challenges', 5, 'Izchil dasturchi', 'Настойчивый разработчик', '5 ta topshiriq qabul qilindi', 'Принято заданий: 5'],
            ['ten-solutions', 'accepted_challenges', 10, 'Topshiriqlar ustasi', 'Мастер заданий', '10 ta topshiriq qabul qilindi', 'Принято заданий: 10'],
            ['team-player', 'completed_projects', 1, 'Jamoa o‘yinchisi', 'Командный игрок', 'Loyiha yakunlandi', 'Завершён проект'],
            ['helper', 'helpful_answers', 1, 'Yordamchi', 'Помощник', 'Javobi foydali deb belgilandi', 'Ответ отмечен полезным'],
            ['mentor', 'helpful_answers', 10, 'Ustoz', 'Наставник', '10 ta javobi foydali deb belgilandi', 'Полезных ответов: 10'],
        ] as [$slug, $metric, $threshold, $nameUz, $nameRu, $descriptionUz, $descriptionRu]) {
            Achievement::updateOrCreate(['slug' => $slug], [
                'metric' => $metric,
                'threshold' => $threshold,
                'name_uz' => $nameUz,
                'name_ru' => $nameRu,
                'description_uz' => $descriptionUz,
                'description_ru' => $descriptionRu,
            ]);
        }
    }
}
