<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('submission_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('submission_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('reviewer_id')->constrained('users')->restrictOnDelete();
            $table->string('decision', 30);
            $table->unsignedTinyInteger('overall_score');
            $table->json('criteria_scores')->nullable();
            $table->text('feedback');
            $table->text('strengths')->nullable();
            $table->text('improvements')->nullable();
            $table->text('recommendations')->nullable();
            $table->timestamp('reviewed_at');
            $table->timestamps();
            $table->index(['reviewer_id', 'reviewed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('submission_reviews');
    }
};
