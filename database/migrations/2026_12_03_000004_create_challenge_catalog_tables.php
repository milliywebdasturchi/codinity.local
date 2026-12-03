<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('challenge_categories', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name_uz');
            $table->string('name_ru');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('challenges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('challenge_categories')->restrictOnDelete();
            $table->foreignId('author_id')->constrained('users')->restrictOnDelete();
            $table->string('title', 180);
            $table->string('slug')->unique();
            $table->string('summary', 500);
            $table->longText('instructions');
            $table->longText('evaluation_criteria')->nullable();
            $table->string('difficulty', 20);
            $table->unsignedSmallInteger('estimated_hours')->nullable();
            $table->string('format', 20)->default('independent');
            $table->string('status', 20)->default('draft');
            $table->boolean('is_premium')->default(false);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->json('resources')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['status', 'published_at']);
            $table->index(['difficulty', 'format', 'is_premium']);
        });

        Schema::create('challenge_technologies', function (Blueprint $table) {
            $table->foreignId('challenge_id')->constrained()->cascadeOnDelete();
            $table->foreignId('technology_id')->constrained()->cascadeOnDelete();
            $table->primary(['challenge_id', 'technology_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('challenge_technologies');
        Schema::dropIfExists('challenges');
        Schema::dropIfExists('challenge_categories');
    }
};
