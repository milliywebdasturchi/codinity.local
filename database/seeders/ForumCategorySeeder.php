<?php

namespace Database\Seeders;

use App\Models\ForumCategory;
use Illuminate\Database\Seeder;

class ForumCategorySeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            'general' => ['Umumiy dasturlash', 'Общее программирование'],
            'backend' => ['Backend', 'Бэкенд'],
            'frontend' => ['Frontend', 'Фронтенд'],
            'mobile' => ['Mobil dasturlash', 'Мобильная разработка'],
            'devops' => ['DevOps', 'DevOps'],
            'databases' => ['Ma’lumotlar bazalari', 'Базы данных'],
            'career' => ['Karyera va suhbat', 'Карьера и собеседования'],
            'help' => ['Yordam / Savol-javob', 'Помощь / Вопросы и ответы'],
            'open-source' => ['Open Source', 'Open Source'],
        ] as $slug => [$nameUz, $nameRu]) {
            ForumCategory::firstOrCreate(['slug' => $slug], ['name_uz' => $nameUz, 'name_ru' => $nameRu]);
        }
    }
}
