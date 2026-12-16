<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Challenge;
use App\Models\ForumTopic;
use App\Models\InterviewQuestion;
use App\Models\LearningMaterial;
use App\Models\Project;
use App\Models\Report;
use App\Models\Role;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    private const DAYS = 30;

    public function index(): View
    {
        $from = Carbon::today()->subDays(self::DAYS - 1);
        $days = collect(range(0, self::DAYS - 1))->map(fn (int $offset) => $from->copy()->addDays($offset));

        // Grouped in PHP so the same code works on MySQL and SQLite.
        $series = function (string $model) use ($from, $days): array {
            $counts = $model::where('created_at', '>=', $from)->pluck('created_at')
                ->countBy(fn ($date) => $date->format('Y-m-d'));

            return $days->map(fn (Carbon $day) => $counts->get($day->format('Y-m-d'), 0))->all();
        };

        return view('admin.dashboard', [
            'stats' => [
                'users' => User::count(),
                'blocked_users' => User::whereNotNull('blocked_at')->count(),
                'challenges' => Challenge::count(),
                'pending_challenges' => Challenge::where('status', 'pending_review')->count(),
                'submissions' => Submission::count(),
                'projects' => Project::count(),
                'materials' => LearningMaterial::count(),
                'questions' => InterviewQuestion::count(),
                'topics' => ForumTopic::count(),
                'pending_reports' => Report::where('status', 'pending')->count(),
            ],
            'verified' => User::whereNotNull('email_verified_at')->count(),
            'roles' => Role::withCount('users')->where('slug', '!=', 'member')->orderByDesc('users_count')->limit(3)->get(),
            'days' => $days,
            'userSeries' => $series(User::class),
            'submissionSeries' => $series(Submission::class),
            'recentUsers' => User::with('roles')->latest('id')->limit(8)->get(),
        ]);
    }

    public function audit(): View
    {
        return view('admin.audit', [
            'logs' => AuditLog::with('user')->latest('id')->paginate(30),
        ]);
    }
}
