<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Project;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProjectRecognitionController extends Controller
{
    /** Marks or unmarks a team member as an active participant (worth XP). */
    public function toggle(Request $request, Project $project, User $user): RedirectResponse
    {
        $this->authorize('recognize-member', [$project, $user]);
        abort_if($project->status === 'archived', 409);

        $member = $project->members()->whereKey($user->id)->firstOrFail();
        $recognize = $member->pivot->recognized_at === null;

        $project->members()->updateExistingPivot($user->id, [
            'recognized_at' => $recognize ? now() : null,
            'recognized_by' => $recognize ? $request->user()->id : null,
        ]);
        AuditLog::record($request->user(), $recognize ? 'project.recognize' : 'project.unrecognize', $project);

        return back()->with('status', __('ui.recognition_saved'));
    }
}
