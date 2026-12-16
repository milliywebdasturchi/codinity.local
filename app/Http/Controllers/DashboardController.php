<?php

namespace App\Http\Controllers;

use App\Models\Challenge;
use App\Models\ForumTopic;
use App\Models\Report;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The cabinet shows only the work areas that match the user's permissions. */
class DashboardController extends Controller
{
    private const ACTIVE = ['in_progress', 'submitted', 'in_review', 'revision_requested'];

    public function __invoke(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        if ($user->isStaff()) {
            return redirect($user->homeRoute());
        }
        $participations = $user->challengeParticipations();

        $workspaces = [];

        if ($user->can('create', Challenge::class)) {
            $workspaces[] = [__('ui.dash_my_authored'), Challenge::where('author_id', $user->id)->count(), route('challenge-management.index')];
        }
        if ($user->can('reviewAny', Challenge::class)) {
            $workspaces[] = [__('ui.admin_stat_pending_challenges'), Challenge::where('status', 'pending_review')->count(), route('challenge-management.index')];
        }
        if ($user->can('moderate', ForumTopic::class)) {
            $workspaces[] = [__('ui.admin_stat_pending_reports'), Report::where('status', 'pending')->count(), route('forum.reports')];
        }
        if ($user->can('admin')) {
            $workspaces[] = [__('ui.admin_stat_users'), User::count(), route('admin.users.index')];
        }

        return view('dashboard', [
            'user' => $user->load(['roles', 'achievements', 'profile']),
            'plan' => $user->currentPlan(),
            'stats' => [
                [__('ui.dash_active_tasks'), (clone $participations)->whereIn('status', self::ACTIVE)->count()],
                [__('ui.dash_accepted'), (clone $participations)->whereIn('status', ['accepted', 'completed'])->count()],
                [__('ui.profile_projects'), $user->projects()->count()],
                [__('ui.achievements'), $user->achievements->count()],
            ],
            'activeTasks' => (clone $participations)->whereIn('status', self::ACTIVE)->with('challenge')->latest('id')->limit(5)->get(),
            'suggested' => Challenge::currentlyPublished()
                ->when(! $user->hasPremiumAccess(), fn ($query) => $query->where('is_premium', false))
                ->where('author_id', '!=', $user->id)
                ->whereDoesntHave('participants', fn ($query) => $query->where('user_id', $user->id))
                ->latest('published_at')->limit(3)->get(),
            'workspaces' => $workspaces,
        ]);
    }
}
