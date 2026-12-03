<?php

namespace App\Http\Controllers;

use App\Http\Requests\SubmissionReviewRequest;
use App\Models\Submission;
use App\Models\SubmissionReview;
use App\Notifications\SubmissionReviewNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SubmissionReviewController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Submission::class);

        $query = Submission::query()
            ->with(['participant.user', 'participant.challenge.category'])
            ->whereHas('participant', fn ($query) => $query->whereIn('status', ['submitted', 'in_review']))
            ->whereDoesntHave('review');

        if (! $request->user()->can('reviewAny', Submission::class)) {
            $query->whereHas('participant.challenge', fn ($query) => $query->where('author_id', $request->user()->id));
        }

        return view('submission-reviews.index', [
            'submissions' => $query->orderBy('submitted_at')->paginate(15),
        ]);
    }

    public function show(Submission $submission): View
    {
        $this->authorize('review', $submission);
        $submission->load(['participant.user', 'participant.challenge.category', 'participant.challenge.technologies']);

        return view('submission-reviews.show', [
            'submission' => $submission,
            'criteria' => $submission->participant->challenge->evaluationCriteriaItems(),
        ]);
    }

    public function store(SubmissionReviewRequest $request, Submission $submission): RedirectResponse
    {
        $this->authorize('review', $submission);
        $validated = $request->validated();
        $submission->loadMissing('participant.user', 'participant.challenge');
        $challenge = $submission->participant->challenge;
        $rubricScores = collect($challenge->evaluationCriteriaItems())
            ->map(fn ($criterion, $index) => [
                'criterion' => $criterion,
                'score' => (int) $validated['criteria_scores'][$index],
            ])
            ->values()
            ->all();

        DB::transaction(function () use ($request, $submission, $validated, $rubricScores) {
            $participant = $submission->participant()
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(in_array($participant->status, ['submitted', 'in_review'], true), 409);
            abort_if($submission->review()->exists(), 409);

            SubmissionReview::create([
                'submission_id' => $submission->id,
                'reviewer_id' => $request->user()->id,
                'decision' => $validated['decision'],
                'overall_score' => $validated['overall_score'],
                'criteria_scores' => $rubricScores === [] ? null : $rubricScores,
                'feedback' => $validated['feedback'],
                'strengths' => $validated['strengths'] ?? null,
                'improvements' => $validated['improvements'] ?? null,
                'recommendations' => $validated['recommendations'] ?? null,
                'reviewed_at' => now(),
            ]);

            $isFinal = in_array($validated['decision'], ['accepted', 'rejected'], true);
            $participant->update([
                'status' => $validated['decision'],
                'completed_at' => $isFinal ? now() : null,
            ]);
        });

        $submission->participant->user->notify(new SubmissionReviewNotification(
            $challenge,
            $validated['decision'],
            (int) $validated['overall_score']
        ));

        return redirect()
            ->route('submission-reviews.index')
            ->with('status', __('ui.submission_review_saved'));
    }
}
