<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/** Counts each calendar day a verified user visits, for the daily XP. */
class CountActiveDay
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $today = now(config('codinity.xp_timezone'))->toDateString();

        if ($user?->hasVerifiedEmail() && substr((string) $user->last_active_on, 0, 10) !== $today) {
            // The condition in the query keeps parallel requests from counting twice.
            DB::table('users')->where('id', $user->id)
                ->where(fn ($query) => $query->whereNull('last_active_on')->orWhereDate('last_active_on', '<', $today))
                ->update(['active_days' => DB::raw('active_days + 1'), 'last_active_on' => $today]);
        }

        return $next($request);
    }
}
