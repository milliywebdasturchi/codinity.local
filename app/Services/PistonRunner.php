<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

/**
 * Piston API client (https://github.com/engineer-man/piston): one synchronous execution per call.
 * Piston has no "wrong answer": comparing the output is the caller's job (ChallengeJudge).
 */
class PistonRunner implements CodeRunner
{
    public function isConfigured(): bool
    {
        return JudgeSettings::pistonUrl() !== null;
    }

    public function execute(string $language, string $source, string $stdin, int $timeLimitMs, int $memoryLimitKb): array
    {
        $runtime = config('codinity.languages.'.$language.'.piston');
        if (! is_array($runtime) || empty($runtime['language'])) {
            throw new CodeRunnerException('The language is not available in Piston.');
        }

        $file = $runtime['file'] ?? 'main.'.config('codinity.languages.'.$language.'.extension', 'txt');
        $runTimeout = max($timeLimitMs, 100) + (int) config('codinity.piston.run_time_bonus_ms', 1000);

        $started = microtime(true);
        try {
            $response = $this->client()->post($this->url('/api/v2/execute'), [
                'language' => $runtime['language'],
                'version' => $runtime['version'] ?? '*',
                'files' => [['name' => $file, 'content' => $source]],
                'stdin' => $stdin,
                'compile_timeout' => (int) config('codinity.piston.compile_timeout_ms', 15000),
                'run_timeout' => $runTimeout,
                'compile_memory_limit' => (int) config('codinity.piston.compile_memory_bytes', 1073741824),
                'run_memory_limit' => max($memoryLimitKb, 1024) * 1024,
            ])->throw();
        } catch (ConnectionException $exception) {
            throw new CodeRunnerException('The code runner is unreachable.', 0, $exception);
        } catch (RequestException $exception) {
            throw new CodeRunnerException('The code runner answered with HTTP '.$exception->response->status().'.', 0, $exception);
        }
        $elapsedMs = (int) round((microtime(true) - $started) * 1000);

        $data = $response->json();
        $run = is_array($data) ? ($data['run'] ?? null) : null;
        if (! is_array($run)) {
            throw new CodeRunnerException('The code runner returned no result.');
        }

        $compile = is_array($data['compile'] ?? null) ? $data['compile'] : null;
        if ($compile !== null && $this->failed($compile)) {
            return [
                'verdict' => 'compile_error',
                'stdout' => '',
                'stderr' => '',
                'compile_output' => $this->tidy((string) ($compile['output'] ?? '') ?: ((string) ($compile['stderr'] ?? '').(string) ($compile['stdout'] ?? ''))),
                'time_ms' => null,
                'memory_kb' => null,
            ];
        }

        $stdout = (string) ($run['stdout'] ?? '');
        $stderr = (string) ($run['stderr'] ?? '');

        // Java runs in source-launcher mode (compile and run in one step): javac failures arrive as a run error.
        if ($compile === null && str_contains($stderr, 'error: compilation failed')) {
            return [
                'verdict' => 'compile_error',
                'stdout' => '',
                'stderr' => '',
                'compile_output' => $this->tidy($stderr),
                'time_ms' => null,
                'memory_kb' => null,
            ];
        }

        $status = (string) ($run['status'] ?? '');
        $signal = $run['signal'] ?? null;
        $code = $run['code'] ?? null;

        $timedOut = $status === 'TO' || ($status === '' && $signal === 'SIGKILL');
        $verdict = match (true) {
            $timedOut => 'time_limit',
            $signal !== null || ($code !== null && (int) $code !== 0) || in_array($status, ['RE', 'SG', 'OL', 'EL', 'XX'], true) => 'runtime_error',
            default => 'ok',
        };

        if ($verdict === 'runtime_error' && $stderr === '') {
            $stderr = trim((string) ($run['message'] ?? '') ?: ($signal !== null ? 'Terminated by '.$signal : 'Exit code '.$code));
        }

        return [
            'verdict' => $verdict,
            'stdout' => $stdout,
            'stderr' => $stderr,
            'compile_output' => '',
            'time_ms' => $this->timeMs($run) ?? $elapsedMs,
            'memory_kb' => isset($run['memory']) && is_numeric($run['memory']) && (int) $run['memory'] > 0 ? (int) ceil((int) $run['memory'] / 1024) : null,
        ];
    }

    public function check(): array
    {
        $runtimes = $this->runtimes();
        $names = [];
        foreach ($runtimes as $runtime) {
            $names[] = strtolower((string) ($runtime['language'] ?? ''));
            foreach ((array) ($runtime['aliases'] ?? []) as $alias) {
                $names[] = strtolower((string) $alias);
            }
        }

        $missing = collect(config('codinity.languages'))
            ->filter(fn (array $language) => ! in_array(strtolower((string) ($language['piston']['language'] ?? '')), $names, true))
            ->pluck('label')
            ->values()
            ->all();

        return ['missing' => $missing, 'available' => count($runtimes)];
    }

    /** @return array<int, array<string, mixed>> */
    public function runtimes(): array
    {
        try {
            $list = $this->client()->get($this->url('/api/v2/runtimes'))->throw()->json();
        } catch (ConnectionException $exception) {
            throw new CodeRunnerException('The code runner is unreachable.', 0, $exception);
        } catch (RequestException $exception) {
            throw new CodeRunnerException('The code runner answered with HTTP '.$exception->response->status().'.', 0, $exception);
        }

        if (! is_array($list)) {
            throw new CodeRunnerException('The code runner returned an unexpected runtime list.');
        }

        return array_values(array_filter($list, 'is_array'));
    }

    /** Compiler output: Piston renames the source ("Main.java.java", "main.cpp.cpp"); show the real file name. */
    private function tidy(string $output): string
    {
        return trim(preg_replace('/\.(\w+)\.\1\b/', '.$1', $output) ?? $output);
    }

    /** A compile (or run) stage that did not end cleanly. */
    private function failed(array $stage): bool
    {
        return ($stage['signal'] ?? null) !== null || (int) ($stage['code'] ?? 0) !== 0;
    }

    /** Wall time if Piston reports it (it includes runtime start-up), else CPU time (both in ms). */
    private function timeMs(array $run): ?int
    {
        foreach (['wall_time', 'cpu_time'] as $key) {
            if (isset($run[$key]) && is_numeric($run[$key]) && $run[$key] > 0) {
                return (int) round((float) $run[$key]);
            }
        }

        return null;
    }

    private function client(): PendingRequest
    {
        return Http::withHeaders(JudgeSettings::pistonHeaders())
            ->acceptJson()
            ->asJson()
            ->timeout((int) config('codinity.judge.http_timeout', 30));
    }

    private function url(string $path): string
    {
        $base = JudgeSettings::pistonUrl();
        if ($base === null) {
            throw new CodeRunnerException('The code runner is not configured.');
        }

        return $base.$path;
    }
}
