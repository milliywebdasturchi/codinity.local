<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const KEY = 'submissions.review_any';

    /**
     * Expert review of solutions was removed; drop its permission from roles that were edited
     * (roles with a NULL permissions column fall back to config and need nothing).
     */
    public function up(): void
    {
        foreach (DB::table('roles')->whereNotNull('permissions')->get(['id', 'permissions']) as $role) {
            $list = json_decode($role->permissions, true);

            if (! is_array($list) || ! in_array(self::KEY, $list, true)) {
                continue;
            }

            DB::table('roles')->where('id', $role->id)->update([
                'permissions' => json_encode(array_values(array_diff($list, [self::KEY]))),
            ]);
        }
    }

    /**
     * Gives the permission back to the moderator role only if it had been edited
     * (an untouched role gets it again from config on its own).
     */
    public function down(): void
    {
        $role = DB::table('roles')->where('slug', 'moderator')->whereNotNull('permissions')->first(['id', 'permissions']);
        $list = $role ? json_decode($role->permissions, true) : null;

        if (is_array($list) && ! in_array(self::KEY, $list, true)) {
            $list[] = self::KEY;
            DB::table('roles')->where('id', $role->id)->update(['permissions' => json_encode(array_values($list))]);
        }
    }
};
