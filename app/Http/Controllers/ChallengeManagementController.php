<?php

namespace App\Http\Controllers;

use App\Http\Requests\ChallengeDataRequest;
use App\Models\AuditLog;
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
        $attributes = $this->challengeAttributes($validated);
        $attributes['author_id'] = $request->user()->id;
        $attributes['status'] = 'draft';

        $challenge = DB::transaction(function () use ($attributes, $technologyIds, $request) {
            $challenge = Challenge::create($attributes);
            $challenge->technologies()->sync($technologyIds);
            $this->saveContent($challenge, $request);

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
        $challenge->load(['author', 'category', 'technologies', 'reviewer', 'languages', 'tests']);

        return view('challenges.manage.show', compact('challenge'));
    }

    public function update(ChallengeDataRequest $request, Challenge $challenge): RedirectResponse
    {
        $this->authorize('update', $challenge);

        $validated = $request->validated();
        $technologyIds = $validated['technology_ids'];
        $attributes = $this->challengeAttributes($validated);

        DB::transaction(function () use ($challenge, $attributes, $technologyIds, $request) {
            $challenge->update($attributes);
            $challenge->technologies()->sync($technologyIds);
            $this->saveContent($challenge, $request);
        });

        return back()->with('status', __('ui.challenge_draft_saved'));
    }

    public function submitForReview(Challenge $challenge): RedirectResponse
    {
        $this->authorize('submitForReview', $challenge);

        abort_unless($challenge->status === 'draft', 409);

        // A task nobody can solve must not reach the catalogue.
        if (! $challenge->languages()->exists() || ! $challenge->tests()->exists()) {
            return back()->withErrors(['content' => __('ui.challenge_needs_content')]);
        }

        $challenge->update([
            'status' => 'pending_review',
            'reviewed_by' => null,
            'reviewed_at' => null,
            'review_notes' => null,
        ]);

        if (\App\Models\Setting::read('auto_publish_challenges') === '1') {
            $challenge->update(['status' => 'published', 'published_at' => now()]);

            return redirect()
                ->route('challenge-management.index')
                ->with('status', __('ui.challenge_published'));
        }

        return redirect()
            ->route('challenge-management.index')
            ->with('status', __('ui.challenge_sent_for_review'));
    }

    public function review(Challenge $challenge): View
    {
        $this->authorize('review', $challenge);
        $challenge->load(['author', 'category', 'technologies', 'reviewer', 'languages', 'tests']);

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
        AuditLog::record(request()->user(), 'challenge.publish', $challenge);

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
        AuditLog::record(request()->user(), 'challenge.request_changes', $challenge);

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
        AuditLog::record(request()->user(), 'challenge.archive', $challenge);

        return redirect()
            ->route('challenge-management.index')
            ->with('status', __('ui.challenge_archived'));
    }

    /** Columns of the challenges table from the validated form data. */
    private function challengeAttributes(array $validated): array
    {
        unset($validated['technology_ids'], $validated['languages'], $validated['tests']);
        // The form no longer has these project-style fields: a request without them leaves the stored values alone.
        if (array_key_exists('resources', $validated)) {
            $validated['resources'] = array_values(array_filter($validated['resources'] ?? []));
        }
        $validated['time_limit_ms'] = $validated['time_limit_ms'] ?? 2000;
        $validated['memory_limit_kb'] = $validated['memory_limit_kb'] ?? 128000;

        return $validated;
    }

    /** Replaces the per-language templates and the tests with what the form sent. */
    private function saveContent(Challenge $challenge, ChallengeDataRequest $request): void
    {
        // A request without these fields (an older form, an API-style call) leaves the content alone.
        if (! $request->has('languages') && ! $request->has('tests')) {
            return;
        }

        $rows = $request->languageRows();
        $challenge->languages()->whereNotIn('language', array_keys($rows))->delete();
        foreach ($rows as $key => $row) {
            $challenge->languages()->updateOrCreate(['language' => $key], $row);
        }

        $challenge->tests()->delete();
        $challenge->tests()->createMany($request->testRows());
    }

    private function formView(Challenge $challenge, string $mode): View
    {
        $challenge->loadMissing(['languages', 'tests']);

        return view('challenges.manage.form', [
            'challenge' => $challenge,
            'mode' => $mode,
            'languageRows' => $challenge->languages->keyBy('language'),
            'testRows' => $challenge->tests,
            'languageConfig' => config('codinity.languages'),
            'categories' => ChallengeCategory::where('is_active', true)->orderBy('name_uz')->get(),
            'technologyGroups' => Technology::orderBy('name')->get()->groupBy('category'),
            'difficulties' => ['beginner', 'junior', 'middle', 'senior', 'expert'],
        ]);
    }
}
