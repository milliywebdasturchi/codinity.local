<?php

namespace App\Http\Controllers;

use App\Models\Challenge;
use App\Models\ChallengeCategory;
use App\Models\ChallengeParticipant;
use App\Models\Technology;
use App\Services\ParticipationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class ChallengeController extends Controller
{
    private const DONE = ['accepted', 'completed'];

    private const DIFFICULTIES = ['beginner', 'junior', 'middle', 'senior', 'expert'];

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'exists:challenge_categories,slug'],
            'technology' => ['nullable', 'string', 'exists:technologies,slug'],
            'difficulty' => ['nullable', 'in:'.implode(',', self::DIFFICULTIES)],
        ]);
        $user = Auth::user();

        $query = $this->catalogue()->with(['category', 'technologies']);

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

        // Numbers follow the order of the whole catalogue (1, 2, 3 ...), whatever the filters hide.
        $challenges = $query->orderBy('id')->paginate(50)->withQueryString();
        $ids = $challenges->getCollection()->modelKeys();

        // Acceptance rate: one grouped query for the whole page. Solutions still waiting for a verdict are not counted.
        $rates = $ids === [] ? collect() : DB::table('submissions')
            ->join('challenge_participants as p', 'p.id', '=', 'submissions.participant_id')
            ->whereIn('p.challenge_id', $ids)
            ->whereNotIn('submissions.status', ['pending', 'review'])
            ->groupBy('p.challenge_id')
            ->selectRaw("p.challenge_id, count(*) as total, sum(case when submissions.status = 'accepted' then 1 else 0 end) as accepted")
            ->get()
            ->keyBy('challenge_id');

        // The signed-in member's own progress on these rows.
        $progress = ($user === null || $ids === []) ? collect() : ChallengeParticipant::query()
            ->where('user_id', $user->id)
            ->whereIn('challenge_id', $ids)
            ->pluck('status', 'challenge_id');

        $totals = $this->catalogue()->reorder()
            ->groupBy('difficulty')->selectRaw('difficulty, count(*) as c')->pluck('c', 'difficulty');
        $solved = $user === null ? collect() : $this->catalogue()->reorder()
            ->whereIn('id', ChallengeParticipant::query()->select('challenge_id')->where('user_id', $user->id)->whereIn('status', self::DONE))
            ->groupBy('difficulty')->selectRaw('difficulty, count(*) as c')->pluck('c', 'difficulty');

        return view('challenges.index', [
            'challenges' => $challenges,
            'numbers' => $this->numbers(),
            'rates' => $rates,
            'progress' => $progress,
            'solvedTotals' => $solved,
            'catalogueTotals' => $totals,
            'categories' => ChallengeCategory::where('is_active', true)->orderBy('name_uz')->get(),
            'technologies' => Technology::whereHas('challenges', fn ($query) => $query->currentlyPublished())
                ->orderBy('name')
                ->get(),
            'filters' => $filters,
            'difficulties' => self::DIFFICULTIES,
        ]);
    }

    public function show(Challenge $challenge): View
    {
        $challenge = $this->publishedChallenge($challenge);
        $user = Auth::user();

        if (! $challenge->isAccessibleTo($user)) {
            return view('challenges.locked', compact('challenge'));
        }

        $challenge->load(['category', 'technologies', 'languages', 'sampleTests']);
        $participant = $user?->challengeParticipations()
            ->where('challenge_id', $challenge->id)
            ->first();
        $submissions = $participant === null
            ? collect()
            : $participant->submissions()->limit(100)->get();

        // Everything the code editor needs; the hidden driver code and hidden tests never leave the server.
        $languages = $challenge->languages
            ->filter(fn ($language) => config('codinity.languages.'.$language->language) !== null)
            ->mapWithKeys(fn ($language) => [$language->language => [
                'key' => $language->language,
                'label' => config('codinity.languages.'.$language->language.'.label'),
                'mode' => config('codinity.languages.'.$language->language.'.mode'),
                'starter_code' => $language->starter_code,
            ]]);

        $previous = $this->catalogue()->where('id', '<', $challenge->id)->orderByDesc('id')->value('slug');
        $next = $this->catalogue()->where('id', '>', $challenge->id)->orderBy('id')->value('slug');

        return view('challenges.show', [
            'challenge' => $challenge,
            'number' => $this->numbers()[$challenge->id] ?? $challenge->id,
            'participant' => $participant,
            'submissions' => $submissions,
            'languages' => $languages,
            'sampleTests' => $challenge->sampleTests,
            'solved' => $participant !== null && in_array($participant->status, self::DONE, true),
            'previousUrl' => $previous ? route('challenges.show', $previous) : null,
            'nextUrl' => $next ? route('challenges.show', $next) : null,
        ]);
    }

    /** A random published challenge the visitor can open (premium ones only for premium members). */
    public function random(Request $request): RedirectResponse
    {
        $query = $this->catalogue();

        if (! (Auth::user()?->hasPremiumAccess() ?? false)) {
            $query->where('is_premium', false);
        }

        $from = (string) $request->query('from', '');
        $slug = (clone $query)->when($from !== '', fn ($query) => $query->where('slug', '!=', $from))->inRandomOrder()->value('slug')
            ?? $query->inRandomOrder()->value('slug');

        return $slug === null
            ? redirect()->route('challenges.index')
            : redirect()->route('challenges.show', $slug);
    }

    /** "Sign in" from the workspace: log in, then come back to the same challenge. */
    public function signIn(Challenge $challenge): RedirectResponse
    {
        $challenge = $this->publishedChallenge($challenge);

        if (Auth::check()) {
            return redirect()->route('challenges.show', $challenge);
        }

        session()->put('url.intended', route('challenges.show', $challenge));

        return redirect()->route('login');
    }

    /** Kept for old links: a user no longer has to join before solving. */
    public function join(Request $request, Challenge $challenge): RedirectResponse
    {
        $challenge = $this->publishedChallenge($challenge);

        abort_unless($challenge->isAccessibleTo($request->user()), 403);

        if (app(ParticipationService::class)->enroll($request->user(), $challenge) === null) {
            return redirect()
                ->route('plans.index')
                ->with('status', __('ui.plans_limit_reached'));
        }

        return redirect()
            ->route('challenges.show', $challenge)
            ->with('status', __('ui.challenge_started'));
    }

    /** Challenge id => its number in the catalogue (the order by id, starting at 1). */
    private function numbers(): Collection
    {
        return $this->catalogue()->orderBy('id')->pluck('id')->values()->flip()->map(fn ($index) => $index + 1);
    }

    /** Published challenges whose category is active: what members can see in the list. */
    private function catalogue(): Builder
    {
        return Challenge::query()
            ->currentlyPublished()
            ->whereHas('category', fn ($query) => $query->where('is_active', true));
    }

    private function publishedChallenge(Challenge $challenge): Challenge
    {
        return Challenge::query()
            ->currentlyPublished()
            ->whereKey($challenge->id)
            ->firstOrFail();
    }
}
