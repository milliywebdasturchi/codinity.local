<?php

namespace Database\Seeders;

use App\Models\LearningCategory;
use Illuminate\Database\Seeder;

class LearningCategorySeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            'git-github' => ['Git va GitHub', 'Git и GitHub'],
            'gitlab' => ['GitLab', 'GitLab'],
            'portfolio' => ['README va portfolio', 'README и портфолио'],
            'code-quality' => ['Kod sifati va standartlar', 'Качество кода и стандарты'],
        ] as $slug => [$nameUz, $nameRu]) {
            LearningCategory::updateOrCreate(
                ['slug' => $slug],
                ['name_uz' => $nameUz, 'name_ru' => $nameRu, 'is_active' => true]
            );
        }
    }
}
