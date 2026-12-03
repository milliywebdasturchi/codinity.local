<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('author_id')->constrained('users')->restrictOnDelete();
            $table->string('title', 180);
            $table->string('slug')->unique();
            $table->string('summary', 500);
            $table->longText('description');
            $table->text('goal');
            $table->text('expected_outcome')->nullable();
            $table->string('difficulty', 20);
            $table->string('type', 20);
            $table->unsignedSmallInteger('max_participants');
            $table->json('required_roles')->nullable();
            $table->string('repository_url', 2048)->nullable();
            $table->timestamp('application_deadline')->nullable();
            $table->string('status', 30)->default('open');
            $table->text('outcome')->nullable();
            $table->string('final_repository_url', 2048)->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['status', 'application_deadline']);
        });

        Schema::create('project_technologies', function (Blueprint $table) {
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('technology_id')->constrained()->cascadeOnDelete();
            $table->primary(['project_id', 'technology_id']);
        });

        Schema::create('project_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('requested_role', 40)->nullable();
            $table->text('message')->nullable();
            $table->string('status', 20)->default('pending');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->unique(['project_id', 'user_id']);
            $table->index(['project_id', 'status']);
        });

        Schema::create('project_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role', 40)->nullable();
            $table->timestamp('joined_at')->useCurrent();
            $table->timestamps();
            $table->unique(['project_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_members');
        Schema::dropIfExists('project_applications');
        Schema::dropIfExists('project_technologies');
        Schema::dropIfExists('projects');
    }
};
