<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ChallengeParticipant;
use App\Models\ForumReply;
use App\Models\ForumTopic;
use App\Models\Project;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ReportController extends Controller
{
    public function __invoke(Request $request)
    {
        $data = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'export' => ['nullable', 'in:csv'],
        ]);
        $from = Carbon::parse($data['from'] ?? now()->subDays(29))->startOfDay();
        $to = Carbon::parse($data['to'] ?? now())->endOfDay();

        $rows = collect([
            'users' => User::query(),
            'participations' => ChallengeParticipant::query(),
            'submissions' => Submission::query(),
            'accepted' => Submission::where('status', 'accepted'),
            'projects' => Project::query(),
            'topics' => ForumTopic::query(),
            'replies' => ForumReply::query(),
        ])->map(fn ($query) => $query->whereBetween('created_at', [$from, $to])->count());

        if (($data['export'] ?? null) === 'csv') {
            return response()->streamDownload(function () use ($rows) {
                $output = fopen('php://output', 'w');
                fwrite($output, "\xEF\xBB\xBF");
                foreach ($rows as $key => $count) {
                    fputcsv($output, [__('ui.report_'.$key), $count]);
                }
                fclose($output);
            }, 'codinity-'.$from->toDateString().'-'.$to->toDateString().'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        return view('admin.reports', ['rows' => $rows, 'from' => $from->toDateString(), 'to' => $to->toDateString()]);
    }
}
