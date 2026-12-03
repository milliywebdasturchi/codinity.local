<?php

namespace App\Http\Controllers;

use App\Http\Requests\ChallengeDataRequest;
use App\Models\Challenge;
use App\Models\ChallengeCategory;
use App\Models\Technology;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ChallengeManagementController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Challenge::class);

        $filters = $request->validate([
            'status' => ['nullable', 'in:draft,pending_review,published,archived'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $query = Challenge::with(['author', 'category'])->withCount('participants');

        if ($request->user()->can('reviewAny', Challenge::class)) {
            if (! empty($filters['status'])) {
                $query->where('status', $filters['status']);
            } else {
                $query->where('status', 'pending_review');
            }
        } else {
            $query->where('author_id', $request->user()->id);

            if (! empty($filters['status'])) {
                $query->where('status', $filters['status']);
            }
        }

        if (! empty($filters['q'])) {
            $query->where(function ($query) use ($filters) {
                $query->where('title', 'like', '%'.$filters['q'].'%')
                    ->orWhere('slug', 'like', '%'.$filters['q'].'%');
            });
        }

        return view('challenges.manage.index', [
            'challenges' => $query->orderByDesc('updated_at')->paginate(15)->withQueryString(),
            'filters' => $filters,
            'statuses' => ['draft', 'pending_review', 'published', 'archived'],
            'canReview' => $request->user()->can('reviewAny', Challenge::class),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Challenge::class);

        return $this->formView(new Challenge, 'create');
    }

    public function store(ChallengeDataRequest $request): RedirectResponse
    {
        $this->authorize('create', Challenge::class);

        $validated = $request->validated();
        $technologyIds = $validated['technology_ids'];
        unset($validated['technology_ids']);
        $validated['resources'] = array_values(array_filter($validated['resources'] ?? []));
        $validated['author_id'] = $request->user()->id;
        $validated['status'] = 'draft';

        $challenge = DB::transaction(function () use ($validated, $technologyIds) {
            $challenge = Challenge::create($validated);
            $challenge->technologies()->sync($technologyIds);

            return $challenge;
        });

        return redirect()
            ->route('challenge-management.edit', $challenge)
            ->with('status', __('ui.challenge_draft_saved'));
    }

    public function edit(Challenge $challenge): View
    {
        $this->authorize('update', $challenge);
        $challenge->load('technologies');

        return $this->formView($challenge, 'edit');
    }

    public function show(Challenge $challenge): View
    {
        $this->authorize('viewManagement', $challenge);
        $challenge->load(['author', 'category', 'technologies', 'reviewer']);

        return view('challenges.manage.show', compact('challenge'));
    }

    public function update(ChallengeDataRequest $request, Challenge $challenge): RedirectResponse
    {
        $this->authorize('update', $challenge);

        $validated = $request->validated();
        $technologyIds = $validated['technology_ids'];
        unset($validated['technology_ids']);
        $validated['resources'] = array_values(array_filter($validated['resources'] ?? []));

        DB::transaction(function () use ($challenge, $validated, $technologyIds) {
            $challenge->update($validated);
            $challenge->technologies()->sync($technologyIds);
        });

        return back()->with('status', __('ui.challenge_draft_saved'));
    }

    public function submitForReview(Challenge $challenge): RedirectResponse
    {
        $this->authorize('submitForReview', $challenge);

        abort_unless($challenge->status === 'draft', 409);

        $challenge->update([
            'status' => 'pending_review',
            'reviewed_by' => null,
            'reviewed_at' => null,
            'review_notes' => null,
        ]);

        return redirect()
            ->route('challenge-management.index')
            ->with('status', __('ui.challenge_sent_for_review'));
    }

    public function review(Challenge $challenge): View
    {
        $this->authorize('review', $challenge);
        $challenge->load(['author', 'category', 'technologies', 'reviewer']);

        return view('challenges.manage.review', compact('challenge'));
    }

    public function publish(Challenge $challenge): RedirectResponse
    {
        $this->authorize('review', $challenge);

        abort_unless($challenge->status === 'pending_review', 409);

        $challenge->update([
            'status' => 'published',
            'published_at' => now(),
            'reviewed_by' => request()->user()->id,
            'reviewed_at' => now(),
            'review_notes' => null,
        ]);

        return redirect()
            ->route('challenge-management.index')
            ->with('status', __('ui.challenge_published'));
    }

    public function requestChanges(Request $request, Challenge $challenge): RedirectResponse
    {
        $this->authorize('review', $challenge);

        abort_unless($challenge->status === 'pending_review', 409);

        $validated = $request->validate([
            'review_notes' => ['required', 'string', 'max:2000'],
        ]);

        $challenge->update([
            'status' => 'draft',
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'review_notes' => $validated['review_notes'],
        ]);

        return redirect()
            ->route('challenge-management.index')
            ->with('status', __('ui.challenge_changes_requested'));
    }

    public function archive(Challenge $challenge): RedirectResponse
    {
        $this->authorize('archive', $challenge);

        abort_if($challenge->status === 'archived', 409);

        $challenge->update([
            'status' => 'archived',
            'reviewed_by' => request()->user()->id,
            'reviewed_at' => now(),
        ]);

        return redirect()
            ->route('challenge-management.index')
            ->with('status', __('ui.challenge_archived'));
    }

    private function formView(Challenge $challenge, string $mode): View
    {
        return view('challenges.manage.form', [
            'challenge' => $challenge,
            'mode' => $mode,
            'categories' => ChallengeCategory::where('is_active', true)->orderBy('name_uz')->get(),
            'technologyGroups' => Technology::orderBy('name')->get()->groupBy('category'),
            'difficulties' => ['beginner', 'junior', 'middle', 'senior', 'expert'],
            'formats' => ['independent', 'project', 'team'],
        ]);
    }
}
