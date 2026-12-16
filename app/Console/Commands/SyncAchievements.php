<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\AchievementService;
use Illuminate\Console\Command;

class SyncAchievements extends Command
{
    protected $signature = 'codinity:sync-achievements';

    protected $description = 'Award achievements for work done before they existed';

    public function handle(AchievementService $achievements): int
    {
        User::query()->chunkById(200, fn ($users) => $users->each(fn (User $user) => $achievements->sync($user)));
        $this->info('Achievements are up to date.');

        return self::SUCCESS;
    }
}
