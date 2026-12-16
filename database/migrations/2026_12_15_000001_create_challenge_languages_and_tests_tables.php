<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('challenge_languages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('challenge_id')->constrained()->cascadeOnDelete();
            $table->string('language', 30); // key from config('codinity.languages')
            $table->longText('starter_code'); // shown to the user in the editor
            $table->longText('driver_code'); // hidden wrapper; contains {{USER_CODE}}
            $table->timestamps();
            $table->unique(['challenge_id', 'language']);
        });

        Schema::create('challenge_tests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('challenge_id')->constrained()->cascadeOnDelete();
            $table->longText('input'); // stdin
            $table->longText('expected_output');
            $table->boolean('is_sample')->default(false);
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
            $table->index(['challenge_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('challenge_tests');
        Schema::dropIfExists('challenge_languages');
    }
};
