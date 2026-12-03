<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            'member' => 'Member / Developer',
            'expert' => 'Expert',
            'moderator' => 'Moderator',
            'administrator' => 'Administrator',
            'premium_member' => 'Premium Member',
        ] as $slug => $name) {
            Role::updateOrCreate(['slug' => $slug], ['name' => $name]);
        }
    }
}
