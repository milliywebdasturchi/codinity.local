<?php

namespace Database\Seeders;

use App\Models\Technology;
use Illuminate\Database\Seeder;

class TechnologySeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            'php' => ['PHP', 'language'],
            'javascript' => ['JavaScript', 'language'],
            'typescript' => ['TypeScript', 'language'],
            'python' => ['Python', 'language'],
            'laravel' => ['Laravel', 'framework'],
            'react' => ['React', 'framework'],
            'vue' => ['Vue.js', 'framework'],
            'nodejs' => ['Node.js', 'framework'],
            'django' => ['Django', 'framework'],
            'mysql' => ['MySQL', 'database'],
            'postgresql' => ['PostgreSQL', 'database'],
            'docker' => ['Docker', 'devops'],
            'git' => ['Git', 'tools'],
            'figma' => ['Figma', 'tools'],
        ] as $slug => [$name, $category]) {
            Technology::updateOrCreate(
                ['slug' => $slug],
                ['name' => $name, 'category' => $category]
            );
        }
    }
}
