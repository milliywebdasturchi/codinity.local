<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('technologies', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('slug')->unique();
            $table->string('category', 30);
            $table->timestamps();
        });

        Schema::create('user_technologies', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('technology_id')->constrained()->cascadeOnDelete();
            $table->string('proficiency', 20)->default('intermediate');
            $table->primary(['user_id', 'technology_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_technologies');
        Schema::dropIfExists('technologies');
    }
};
