<?php

namespace App\Http\Controllers;

use App\Models\Challenge;
use App\Models\ForumTopic;
use App\Models\Report;
use Illuminate\View\View;

/** The moderator's desk: what is waiting for a decision right now. */
class ModerationDashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('moderation.dashboard', [
            'counts' => [
                'reports' => [Report::where('status', 'pending')->count(), route('forum.reports'), 'bg-pastel-rose text-rose-700'],
                'challenges' => [Challenge::where('status', 'pending_review')->count(), route('challenge-management.index'), 'bg-pastel-lemon text-amber-800'],
                'topics' => [ForumTopic::where('created_at', '>=', now()->subDay())->count(), route('forum.index'), 'bg-pastel-mint text-emerald-700'],
            ],
            'reports' => Report::where('status', 'pending')->with(['user', 'reportable'])->latest()->limit(6)->get(),
            'challenges' => Challenge::where('status', 'pending_review')->with('author')->latest('updated_at')->limit(6)->get(),
        ]);
    }
}
