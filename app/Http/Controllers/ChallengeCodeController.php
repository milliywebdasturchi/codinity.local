<?php

namespace App\Http\Controllers;

use App\Models\Challenge;
use App\Models\ChallengeLanguage;
use App\Models\ChallengeParticipant;
use App\Models\Submission;
use App\Services\AchievementService;
use App\Services\ChallengeJudge;
use App\Services\CodeRunner;
use App\Services\CodeRunnerException;
use App\Services\ParticipationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * The editor's two buttons. Run: all tests (or the custom input), nothing saved, no XP.
 * Submit: all tests, always judged automatically, saved; the first accepted solution gives XP.
 */
class ChallengeCodeController extends Controller
{
    private const DONE = ['accepted', 'completed'];

    public function __construct(
        private readonly CodeRunner $runner,
        private readonly ChallengeJudge $judge,
        private readonly ParticipationService $participation,
    ) {}

    public function run(Request $request, Challenge $challenge): JsonResponse
    {
        [$challenge, $language, $data] = $this->prepare($request, $challenge, true);

        if (! $this->runner->isConfigured()) {
            return $this->error('not_configured', __('ui.judge_not_configured'), 503);
        }

        try {
            if (filled($data['input'] ?? null)) {
                return response()->json(['ok' => true, 'custom' => true] + $this->judge->runCustom($challenge, $language, $data['code'], $data['input']));
            }

            if (! $challenge->tests()->exists()) {
                return $this->error('no_tests', __('ui.judge_no_tests'), 422);
            }

            $alreadySolved = $request->user()->challengeParticipations()
                ->where('challenge_id', $challenge->id)
                ->whereIn('status', self::DONE)
                ->exists();

            return response()->json(['ok' => true, 'custom' => false, 'already_solved' => $alreadySolved] + $this->judge->runAll($challenge, $language, $data['code']));
        } catch (CodeRunnerException $exception) {
            return $this->unavailable($exception);
        }
    }

    public function submit(Request $request, Challenge $challenge): JsonResponse
    {
        [$challenge, $language, $data] = $this->prepare($request, $challenge, false);
        $user = $request->user();

        // Nothing is saved (not even a participation) when the code cannot be checked.
        if (! $this->runner->isConfigured()) {
            return $this->error('not_configured', __('ui.judge_not_configured'), 503);
        }

        if (! $challenge->tests()->exists()) {
            return $this->error('no_tests', __('ui.judge_no_tests'), 422);
        }

        // The first submission creates the participation; no "join" step is needed.
        $participant = $this->participation->enroll($user, $challenge);
        if ($participant === null) {
            return $this->error('limit_reached', __('ui.plans_limit_reached'), 403, ['redirect' => route('plans.index')]);
        }

        try {
            $outcome = $this->judge->judge($challenge, $language, $data['code']);
        } catch (CodeRunnerException $exception) {
            return $this->unavailable($exception);
        }

        [$submission, $firstAccepted] = DB::transaction(function () use ($participant, $language, $data, $outcome) {
            $participant = ChallengeParticipant::query()->whereKey($participant->id)->lockForUpdate()->firstOrFail();

            $alreadySolved = in_array($participant->status, self::DONE, true);
            $status = $outcome['status'];

            $submission = $participant->submissions()->create([
                'version' => ($participant->submissions()->max('version') ?? 0) + 1,
                'language' => $language->language,
                'code' => $data['code'],
                'status' => $status,
                'passed_tests' => $outcome['passed_tests'],
                'total_tests' => $outcome['total_tests'],
                'runtime_ms' => $outcome['runtime_ms'],
                'memory_kb' => $outcome['memory_kb'],
                'details' => $outcome['details'],
                'submitted_at' => now(),
            ]);

            $firstAccepted = false;
            if ($status === 'accepted' && ! $alreadySolved) {
                // XP is counted from accepted participations, so this is the one and only award.
                $participant->update(['status' => 'accepted', 'completed_at' => now()]);
                $firstAccepted = true;
            } elseif (! $alreadySolved && $participant->status !== 'in_progress') {
                // Also frees participations left in a former review state.
                $participant->update(['status' => 'in_progress', 'completed_at' => null]);
            }

            return [$submission, $firstAccepted];
        });

        if ($firstAccepted) {
            app(AchievementService::class)->sync($user);
        }

        return response()->json([
            'ok' => true,
            'status' => $submission->status,
            'accepted' => $submission->status === 'accepted',
            'xp_awarded' => $firstAccepted ? (int) config('codinity.xp.challenge') : 0,
            'first_accepted' => $firstAccepted,
            'submission' => $this->present($submission),
        ]);
    }

    /** @return array{0: Challenge, 1: ChallengeLanguage, 2: array<string, mixed>} */
    private function prepare(Request $request, Challenge $challenge, bool $allowInput): array
    {
        $challenge = Challenge::query()->currentlyPublished()->whereKey($challenge->id)->firstOrFail();
        abort_unless($challenge->isAccessibleTo($request->user()), 403);

        $rules = [
            'language' => ['required', 'string', Rule::in(array_keys(config('codinity.languages')))],
            'code' => ['required', 'string', 'max:'.config('codinity.judge.code_max_chars')],
        ];
        if ($allowInput) {
            $rules['input'] = ['nullable', 'string', 'max:20000'];
        }
        $data = $request->validate($rules);

        $language = $challenge->languages()->where('language', $data['language'])->first();
        if ($language === null) {
            throw ValidationException::withMessages(['language' => __('ui.judge_language_unavailable')]);
        }

        return [$challenge, $language, $data];
    }

    /** @return array<string, mixed> */
    private function present(Submission $submission): array
    {
        return [
            'id' => $submission->id,
            'version' => $submission->version,
            'language' => $submission->language,
            'status' => $submission->status,
            'passed_tests' => $submission->passed_tests,
            'total_tests' => $submission->total_tests,
            'runtime_ms' => $submission->runtime_ms,
            'memory_kb' => $submission->memory_kb,
            'details' => $submission->details,
            'submitted_at' => $submission->submitted_at->toIso8601String(),
        ];
    }

    private function unavailable(CodeRunnerException $exception): JsonResponse
    {
        report($exception);

        return $this->error('unavailable', __('ui.judge_unavailable'), 503);
    }

    private function error(string $code, string $message, int $status, array $extra = []): JsonResponse
    {
        return response()->json(['ok' => false, 'error' => $code, 'message' => $message] + $extra, $status);
    }
}
