<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    public function run(): void
    {
        Plan::firstOrCreate(['slug' => Plan::FREE], [
            'name_uz' => 'Bepul',
            'name_ru' => 'Бесплатный',
            'features_uz' => "Ochiq topshiriqlarda qatnashish\nOchiq Academy materiallari\nForum va ommaviy profil",
            'features_ru' => "Участие в открытых заданиях\nОткрытые материалы Academy\nФорум и публичный профиль",
        ]);

        // Stays hidden until an administrator sets a price and activates it.
        Plan::firstOrCreate(['slug' => 'premium'], [
            'name_uz' => 'Premium',
            'name_ru' => 'Премиум',
            'features_uz' => 'Premium topshiriqlarga kirish',
            'features_ru' => 'Доступ к премиум-заданиям',
            'grants_premium' => true,
            'is_active' => false,
        ]);
    }
}
