<?php

namespace Database\Seeders;

use App\Models\InterviewCategory;
use Illuminate\Database\Seeder;

class InterviewCategorySeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            'php' => ['PHP', 'PHP'],
            'laravel' => ['Laravel', 'Laravel'],
            'javascript' => ['JavaScript', 'JavaScript'],
            'python' => ['Python', 'Python'],
            'sql' => ['SQL va ma’lumotlar bazalari', 'SQL и базы данных'],
            'algorithms' => ['Algoritmlar', 'Алгоритмы'],
            'oop' => ['Obyektga yo‘naltirilgan dasturlash', 'Объектно-ориентированное программирование'],
        ] as $slug => [$nameUz, $nameRu]) {
            InterviewCategory::updateOrCreate(
                ['slug' => $slug],
                ['name_uz' => $nameUz, 'name_ru' => $nameRu, 'is_active' => true]
            );
        }
    }
}
