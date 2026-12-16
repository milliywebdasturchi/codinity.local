<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\ForumReply;
use App\Models\ForumTopic;
use App\Models\Report;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ForumModerationController extends Controller
{
    public function reportTopic(Request $request, ForumTopic $topic): RedirectResponse
    {
        abort_if($topic->is_hidden, 404);

        return $this->report($request, $topic);
    }

    public function reportReply(Request $request, ForumReply $reply): RedirectResponse
    {
        abort_if($reply->topic === null || $reply->topic->is_hidden, 404);

        return $this->report($request, $reply);
    }

    public function reports(): View
    {
        $this->authorize('moderate', ForumTopic::class);

        return view('forum.reports', [
            'reports' => Report::where('status', 'pending')
                ->with(['user', 'reportable'])
                ->oldest('id')
                ->paginate(20),
        ]);
    }

    public function closeReport(Request $request, Report $report): RedirectResponse
    {
        $this->authorize('moderate', ForumTopic::class);
        $data = $request->validate(['status' => ['required', 'in:resolved,dismissed']]);
        abort_unless($report->status === 'pending', 409);

        $report->update($data + ['reviewed_by' => $request->user()->id, 'reviewed_at' => now()]);
        AuditLog::record($request->user(), 'report.'.$data['status'], $report);

        return back()->with('status', __('ui.forum_report_closed'));
    }

    public function toggleHidden(Request $request, ForumTopic $topic): RedirectResponse
    {
        return $this->toggle($request, $topic, 'is_hidden', 'topic.hide', 'topic.restore');
    }

    public function toggleClosed(Request $request, ForumTopic $topic): RedirectResponse
    {
        return $this->toggle($request, $topic, 'is_closed', 'topic.close', 'topic.reopen');
    }

    public function destroyTopic(Request $request, ForumTopic $topic): RedirectResponse
    {
        $this->authorize('moderate', ForumTopic::class);
        $topic->delete();
        AuditLog::record($request->user(), 'topic.delete', $topic);

        return redirect()->route('forum.index')->with('status', __('ui.forum_topic_deleted'));
    }

    public function destroyReply(Request $request, ForumReply $reply): RedirectResponse
    {
        $this->authorize('moderate', ForumTopic::class);
        ForumTopic::where('helpful_reply_id', $reply->id)->update(['helpful_reply_id' => null]);
        $reply->delete();
        AuditLog::record($request->user(), 'reply.delete', $reply);

        return back()->with('status', __('ui.forum_reply_deleted'));
    }

    private function toggle(Request $request, ForumTopic $topic, string $field, string $on, string $off): RedirectResponse
    {
        $this->authorize('moderate', ForumTopic::class);
        $topic->update([$field => ! $topic->$field]);
        AuditLog::record($request->user(), $topic->$field ? $on : $off, $topic);

        return back()->with('status', __('ui.forum_moderation_saved'));
    }

    private function report(Request $request, ForumTopic|ForumReply $content): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:1000']]);
        $content->reports()->firstOrCreate(['user_id' => $request->user()->id], $data);

        return back()->with('status', __('ui.forum_report_sent'));
    }
}
