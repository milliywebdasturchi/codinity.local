<?php

namespace App\Http\Controllers;

use App\Http\Requests\SubmissionRequest;
use App\Models\Challenge;
use App\Models\ChallengeParticipant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class SubmissionController extends Controller
{
    public function store(SubmissionRequest $request, Challenge $challenge): RedirectResponse
    {
        $challenge = Challenge::query()
            ->currentlyPublished()
            ->whereKey($challenge->id)
            ->firstOrFail();

        abort_unless($challenge->isAccessibleTo($request->user()), 403);

        $participant = ChallengeParticipant::query()
            ->where('challenge_id', $challenge->id)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        DB::transaction(function () use ($request, $participant) {
            $participant = ChallengeParticipant::query()
                ->whereKey($participant->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(in_array($participant->status, ['in_progress', 'revision_requested'], true), 409);

            $version = ($participant->submissions()->max('version') ?? 0) + 1;
            $participant->submissions()->create([
                'version' => $version,
                'repository_url' => $request->validated('repository_url'),
                'notes' => $request->validated('notes'),
                'submitted_at' => now(),
            ]);
            $participant->update(['status' => 'submitted']);
        });

        return redirect()
            ->route('challenges.show', $challenge)
            ->with('status', __('ui.submission_saved'));
    }
}
