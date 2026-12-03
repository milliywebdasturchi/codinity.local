<?php

namespace App\Http\Controllers;

use App\Models\Challenge;
use App\Models\ChallengeCategory;
use App\Models\ChallengeParticipant;
use App\Models\Technology;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ChallengeController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'exists:challenge_categories,slug'],
            'technology' => ['nullable', 'string', 'exists:technologies,slug'],
            'difficulty' => ['nullable', 'in:beginner,junior,middle,senior,expert'],
            'format' => ['nullable', 'in:independent,project,team'],
            'access' => ['nullable', 'in:free,premium'],
            'sort' => ['nullable', 'in:newest,popular'],
        ]);

        $query = Challenge::query()
            ->currentlyPublished()
            ->with(['category', 'technologies'])
            ->whereHas('category', fn ($query) => $query->where('is_active', true))
            ->withCount('participants');

        if (! empty($filters['q'])) {
            $query->where(function ($query) use ($filters) {
                $query->where('title', 'like', '%'.$filters['q'].'%')
                    ->orWhere('summary', 'like', '%'.$filters['q'].'%');
            });
        }

        if (! empty($filters['category'])) {
            $query->whereHas('category', fn ($query) => $query->where('slug', $filters['category']));
        }

        if (! empty($filters['technology'])) {
            $query->whereHas('technologies', fn ($query) => $query->where('slug', $filters['technology']));
        }

        if (! empty($filters['difficulty'])) {
            $query->where('difficulty', $filters['difficulty']);
        }

        if (! empty($filters['format'])) {
            $query->where('format', $filters['format']);
        }

        if (isset($filters['access'])) {
            $query->where('is_premium', $filters['access'] === 'premium');
        }

        if (($filters['sort'] ?? 'newest') === 'popular') {
            $query->orderByDesc('participants_count');
        }

        $challenges = $query->orderByDesc('published_at')->paginate(12)->withQueryString();

        return view('challenges.index', [
            'challenges' => $challenges,
            'categories' => ChallengeCategory::where('is_active', true)->orderBy('name_uz')->get(),
            'technologies' => Technology::whereHas('challenges', fn ($query) => $query->currentlyPublished())
                ->orderBy('name')
                ->get(),
            'filters' => $filters,
            'difficulties' => ['beginner', 'junior', 'middle', 'senior', 'expert'],
            'formats' => ['independent', 'project', 'team'],
        ]);
    }

    public function show(Challenge $challenge): View
    {
        $challenge = $this->publishedChallenge($challenge);
        $user = Auth::user();

        if (! $challenge->isAccessibleTo($user)) {
            return view('challenges.locked', compact('challenge'));
        }

        $challenge->load(['category', 'technologies']);
        $participant = $user?->challengeParticipations()
            ->where('challenge_id', $challenge->id)
            ->with('submissions.review.reviewer')
            ->first();

        return view('challenges.show', compact('challenge', 'participant'));
    }

    public function join(Request $request, Challenge $challenge): RedirectResponse
    {
        $challenge = $this->publishedChallenge($challenge);

        abort_unless($challenge->isAccessibleTo($request->user()), 403);

        ChallengeParticipant::query()->insertOrIgnore([
            'challenge_id' => $challenge->id,
            'user_id' => $request->user()->id,
            'status' => 'in_progress',
            'started_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()
            ->route('challenges.show', $challenge)
            ->with('status', __('ui.challenge_started'));
    }

    private function publishedChallenge(Challenge $challenge): Challenge
    {
        return Challenge::query()
            ->currentlyPublished()
            ->whereKey($challenge->id)
            ->firstOrFail();
    }
}
