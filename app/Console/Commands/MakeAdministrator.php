<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;

class MakeAdministrator extends Command
{
    protected $signature = 'codinity:make-admin {email : E-mail of an already registered user}';

    protected $description = 'Grant the administrator role to an existing, verified user';

    public function handle(): int
    {
        $user = User::where('email', $this->argument('email'))->first();

        if ($user === null || $user->email_verified_at === null || $user->blocked_at !== null) {
            $this->error('The user must be registered, e-mail verified and not blocked.');

            return self::FAILURE;
        }

        $role = Role::firstOrCreate(['slug' => 'administrator'], ['name' => 'Administrator']);
        $user->roles()->syncWithoutDetaching([$role->id]);
        $this->info('Administrator role granted.');

        return self::SUCCESS;
    }
}
