<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // format, estimated_hours, resources, evaluation_criteria, starts_at and ends_at are left in
        // place (all nullable or defaulted): removing them could break existing data and views.
        Schema::table('challenges', function (Blueprint $table) {
            $table->unsignedInteger('time_limit_ms')->default(2000)->after('is_premium');
            $table->unsignedInteger('memory_limit_kb')->default(128000)->after('time_limit_ms');
        });

        Schema::table('submissions', function (Blueprint $table) {
            $table->string('language', 30)->nullable()->after('version');
            $table->longText('code')->nullable()->after('language');
            $table->string('status', 20)->default('pending')->after('code');
            $table->unsignedSmallInteger('passed_tests')->default(0)->after('status');
            $table->unsignedSmallInteger('total_tests')->default(0)->after('passed_tests');
            $table->unsignedInteger('runtime_ms')->nullable()->after('total_tests');
            $table->unsignedInteger('memory_kb')->nullable()->after('runtime_ms');
            $table->json('details')->nullable()->after('memory_kb');
            $table->index('status');
        });

        // Rows that predate this migration were repository links waiting for an expert.
        DB::table('submissions')->update(['status' => 'review']);

        // Repository links are no longer collected. MySQL keeps the old values (nullable);
        // SQLite (used by tests) cannot alter a column without doctrine/dbal, so it drops it.
        if (DB::getDriverName() === 'sqlite') {
            Schema::table('submissions', function (Blueprint $table) {
                $table->dropColumn('repository_url');
            });
        } else {
            DB::statement('ALTER TABLE submissions MODIFY repository_url VARCHAR(2048) NULL');
        }

        // XP earned from challenges that were removed; added to the XP summary.
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedInteger('legacy_xp')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('legacy_xp');
        });

        Schema::table('submissions', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropColumn(['language', 'code', 'status', 'passed_tests', 'total_tests', 'runtime_ms', 'memory_kb', 'details']);
        });

        Schema::table('challenges', function (Blueprint $table) {
            $table->dropColumn(['time_limit_ms', 'memory_limit_kb']);
        });
    }
};
