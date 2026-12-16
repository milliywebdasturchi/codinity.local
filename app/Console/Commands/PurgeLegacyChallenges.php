<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * One-time clean-up for the move to algorithmic challenges: removes every challenge with
 * everything attached to it. It is a command, not a migration, so production data is never
 * touched by a deploy. Needs a database dump to exist first.
 */
class PurgeLegacyChallenges extends Command
{
    protected $signature = 'codinity:purge-challenges
        {--backup= : Path of the SQL dump taken just before (must exist and not be empty)}
        {--force : Do not ask for confirmation}';

    protected $description = 'Deletes ALL challenges, participations, submissions, reviews and their notifications/bookmarks (irreversible)';

    public function handle(): int
    {
        if (app()->isProduction()) {
            $this->error('Refusing to run in production.');

            return self::FAILURE;
        }

        $backup = (string) $this->option('backup');
        if ($backup === '' || ! is_file($backup) || filesize($backup) < 1024) {
            $this->error('Pass --backup=<path> of a database dump that exists and is not empty.');

            return self::FAILURE;
        }

        $tail = (string) file_get_contents($backup, false, null, max(0, filesize($backup) - 200));
        if (! str_contains($tail, 'Dump completed')) {
            $this->error('The dump looks incomplete (no "Dump completed" line at the end).');

            return self::FAILURE;
        }

        $xp = (int) config('codinity.xp.challenge');
        $accepted = DB::table('challenge_participants')->whereIn('status', ['accepted', 'completed'])
            ->selectRaw('user_id, count(*) as total')->groupBy('user_id')->pluck('total', 'user_id');

        $counts = [
            'challenges' => DB::table('challenges')->count(),
            'challenge_participants' => DB::table('challenge_participants')->count(),
            'submissions' => DB::table('submissions')->count(),
            'submission_reviews' => DB::table('submission_reviews')->count(),
            'challenge_technologies' => DB::table('challenge_technologies')->count(),
            'bookmarks (challenges)' => $this->bookmarks()->count(),
            'notifications (reviews)' => $this->notifications()->count(),
        ];

        $this->table(['Table', 'Rows to delete'], collect($counts)->map(fn ($count, $table) => [$table, $count])->values()->all());
        $this->line('XP kept as legacy_xp: '.($accepted->sum() * $xp).' ('.$accepted->count().' users, '.$accepted->sum().' accepted tasks x '.$xp.' XP)');

        if (! $this->option('force') && ! $this->confirm('Delete this data permanently?')) {
            $this->warn('Nothing was deleted.');

            return self::FAILURE;
        }

        DB::transaction(function () use ($accepted, $xp) {
            // XP is counted from accepted participations, so it is moved to a fixed amount first.
            foreach ($accepted as $userId => $total) {
                DB::table('users')->where('id', $userId)->increment('legacy_xp', $total * $xp);
            }

            DB::table('submission_reviews')->delete();
            DB::table('submissions')->delete();
            DB::table('challenge_participants')->delete();
            $this->bookmarks()->delete();
            $this->notifications()->delete();
            DB::table('challenge_tests')->delete();
            DB::table('challenge_languages')->delete();
            DB::table('challenge_technologies')->delete();
            DB::table('challenges')->delete(); // query builder: soft-deleted rows go too
        });

        $this->info('Done.');

        return self::SUCCESS;
    }

    private function bookmarks()
    {
        return DB::table('bookmarks')->where('bookmarkable_type', 'like', '%Challenge');
    }

    private function notifications()
    {
        return DB::table('notifications')->where('type', 'App\\Notifications\\SubmissionReviewNotification'); // class removed; old rows may remain
    }
}
