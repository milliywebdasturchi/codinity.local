<?php

namespace App\Services;

use App\Models\Challenge;
use App\Models\ChallengeLanguage;
use App\Models\ChallengeTest;
use Illuminate\Support\Collection;

/**
 * Checks a user's code against a challenge's tests through the CodeRunner.
 * Every method throws CodeRunnerException if the runner itself fails.
 */
class ChallengeJudge
{
    public function __construct(private readonly CodeRunner $runner) {}

    /**
     * "Run": every test, samples and hidden ones. A failure does not stop the rest, except after a
     * compile error, which would repeat for each one. Hidden tests are reported by number and verdict
     * only: their input, expected output and actual output never leave the server.
     *
     * @return array{status: string, passed: int, total: int, all_passed: bool, runtime_ms: ?int, memory_kb: ?int, compile_output: ?string, results: array<int, array<string, mixed>>}
     */
    public function runAll(Challenge $challenge, ChallengeLanguage $language, string $code): array
    {
        $tests = $challenge->tests()->get();
        $program = $language->buildProgram($code);
        $results = [];
        $status = 'accepted';
        $compileOutput = null;
        $passed = 0;

        foreach ($tests as $index => $test) {
            $run = $this->runTest($challenge, $language, $program, $test);

            if ($run['verdict'] === 'compile_error') {
                $status = 'compile_error';
                $compileOutput = $this->clip($run['compile_output']);
                break;
            }

            $result = $this->describe($run, $test, $index + 1);
            $passed += $result['passed'] ? 1 : 0;
            if (! $result['passed'] && $status === 'accepted') {
                $status = $result['status'];
            }
            $results[] = $test->is_sample ? $result + ['hidden' => false] : [
                'index' => $result['index'],
                'hidden' => true,
                'passed' => $result['passed'],
                'status' => $result['status'],
                'runtime_ms' => $result['runtime_ms'],
                'memory_kb' => $result['memory_kb'],
            ];
        }

        return [
            'status' => $status,
            'passed' => $passed,
            'total' => $tests->count(),
            'all_passed' => $status === 'accepted' && $tests->isNotEmpty() && $passed === $tests->count(),
            'runtime_ms' => $this->max($results, 'runtime_ms'),
            'memory_kb' => $this->max($results, 'memory_kb'),
            'compile_output' => $compileOutput,
            'results' => $results,
        ];
    }

    /**
     * "Run" with the user's own input: no expected output, only what the program printed.
     *
     * @return array{status: string, stdout: string, stderr: string, compile_output: string, runtime_ms: ?int, memory_kb: ?int}
     */
    public function runCustom(Challenge $challenge, ChallengeLanguage $language, string $code, string $input): array
    {
        $run = $this->runner->execute(
            $language->language,
            $language->buildProgram($code),
            $input,
            $challenge->time_limit_ms,
            $this->memoryLimit($challenge, $language)
        );

        return [
            'status' => $run['verdict'] === 'ok' ? 'ok' : $run['verdict'],
            'stdout' => $this->clip($run['stdout']),
            'stderr' => $this->clip($run['stderr']),
            'compile_output' => $this->clip($run['compile_output']),
            'runtime_ms' => $run['time_ms'],
            'memory_kb' => $run['memory_kb'],
        ];
    }

    /**
     * "Submit": all tests in order, stopping at the first failure.
     * Hidden tests are reported by number only.
     *
     * @return array{status: string, passed_tests: int, total_tests: int, runtime_ms: ?int, memory_kb: ?int, details: array<string, mixed>}
     */
    public function judge(Challenge $challenge, ChallengeLanguage $language, string $code): array
    {
        $tests = $challenge->tests()->get();
        $program = $language->buildProgram($code);
        $passed = 0;
        $runtime = null;
        $memory = null;

        foreach ($tests as $index => $test) {
            $run = $this->runTest($challenge, $language, $program, $test);

            if ($run['verdict'] === 'compile_error') {
                return $this->outcome('compile_error', 0, $tests->count(), null, null, [
                    'compile_output' => $this->clip($run['compile_output']),
                ]);
            }

            $runtime = max($runtime ?? 0, $run['time_ms'] ?? 0);
            $memory = max($memory ?? 0, $run['memory_kb'] ?? 0);
            $result = $this->describe($run, $test, $index + 1);

            if (! $result['passed']) {
                $details = ['failed_test' => $index + 1, 'is_sample' => $test->is_sample];
                if ($test->is_sample) {
                    $details += ['input' => $result['input'], 'expected' => $result['expected'], 'actual' => $result['actual']];
                }
                if ($result['stderr'] !== '') {
                    $details['stderr'] = $result['stderr'];
                }

                return $this->outcome($result['status'], $passed, $tests->count(), $runtime, $memory, $details);
            }

            $passed++;
        }

        return $this->outcome('accepted', $passed, $tests->count(), $runtime, $memory, []);
    }

    /** Output comparison: line endings unified, trailing spaces of each line and the ends of the text ignored. */
    public static function normalize(string $text): string
    {
        $lines = preg_split('/\R/u', $text) ?: [];

        return trim(implode("\n", array_map('rtrim', $lines)));
    }

    /** @return array{verdict: string, stdout: string, stderr: string, compile_output: string, time_ms: ?int, memory_kb: ?int} */
    private function runTest(Challenge $challenge, ChallengeLanguage $language, string $program, ChallengeTest $test): array
    {
        return $this->runner->execute(
            $language->language,
            $program,
            $test->input,
            $challenge->time_limit_ms,
            $this->memoryLimit($challenge, $language)
        );
    }

    /** @param array<string, mixed> $run */
    private function describe(array $run, ChallengeTest $test, int $index): array
    {
        $actual = $run['stdout'];
        $passed = $run['verdict'] === 'ok' && self::normalize($actual) === self::normalize($test->expected_output);
        $status = match (true) {
            $passed => 'accepted',
            $run['verdict'] === 'ok' => 'wrong_answer',
            default => $run['verdict'], // runtime_error | time_limit
        };

        return [
            'index' => $index,
            'passed' => $passed,
            'status' => $status,
            'input' => $this->clip($test->input),
            'expected' => $this->clip($test->expected_output),
            'actual' => $this->clip(rtrim($actual)),
            'stderr' => $this->clip($run['stderr']),
            'runtime_ms' => $run['time_ms'],
            'memory_kb' => $run['memory_kb'],
        ];
    }

    private function outcome(string $status, int $passed, int $total, ?int $runtime, ?int $memory, array $details): array
    {
        return [
            'status' => $status,
            'passed_tests' => $passed,
            'total_tests' => $total,
            'runtime_ms' => $runtime,
            'memory_kb' => $memory,
            'details' => $details,
        ];
    }

    private function memoryLimit(Challenge $challenge, ChallengeLanguage $language): int
    {
        return max($challenge->memory_limit_kb, (int) config('codinity.languages.'.$language->language.'.min_memory_kb', 0));
    }

    private function clip(string $text): string
    {
        $max = (int) config('codinity.judge.output_max_chars', 4000);

        return mb_strlen($text) > $max ? mb_substr($text, 0, $max).'…' : $text;
    }

    /** @param array<int, array<string, mixed>> $results */
    private function max(array $results, string $key): ?int
    {
        $values = Collection::make($results)->pluck($key)->filter(fn ($value) => $value !== null);

        return $values->isEmpty() ? null : (int) $values->max();
    }
}
