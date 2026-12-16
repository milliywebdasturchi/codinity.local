<?php

namespace Database\Seeders;

use App\Models\ChallengeCategory;
use Illuminate\Database\Seeder;

class ChallengeCategorySeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            'backend' => ['Backend', 'Бэкенд'],
            'frontend' => ['Frontend', 'Фронтенд'],
            'database' => ['Ma’lumotlar bazalari', 'Базы данных'],
            'devops' => ['DevOps', 'DevOps'],
            'arrays' => ['Massivlar', 'Массивы'],
            'strings' => ['Satrlar', 'Строки'],
            'math' => ['Matematika', 'Математика'],
        ] as $slug => [$nameUz, $nameRu]) {
            ChallengeCategory::updateOrCreate(
                ['slug' => $slug],
                ['name_uz' => $nameUz, 'name_ru' => $nameRu, 'is_active' => true]
            );
        }
    }
}
