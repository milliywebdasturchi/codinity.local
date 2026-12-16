<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

/** Judge0 CE API client (https://ce.judge0.com): one synchronous submission per call. */
class Judge0Runner implements CodeRunner
{
    // Judge0 status ids: 3 accepted, 4 wrong answer (only with expected_output), 5 time limit,
    // 6 compilation error, 7-12 runtime errors, 13 internal error, 14 exec format error.
    private const STATUS_TIME_LIMIT = 5;

    private const STATUS_COMPILE_ERROR = 6;

    private const STATUS_INTERNAL_ERROR = 13;

    public function isConfigured(): bool
    {
        return JudgeSettings::isJudge0Configured();
    }

    public function execute(string $language, string $source, string $stdin, int $timeLimitMs, int $memoryLimitKb): array
    {
        $languageId = (int) config('codinity.languages.'.$language.'.judge0_language_id');
        $cpuSeconds = max($timeLimitMs, 100) / 1000;

        try {
            $response = $this->client()->post($this->url('/submissions').'?base64_encoded=true&wait=true', [
                'language_id' => $languageId,
                'source_code' => base64_encode($source),
                'stdin' => base64_encode($stdin),
                'cpu_time_limit' => $cpuSeconds,
                'wall_time_limit' => $cpuSeconds * 2 + 2,
                'memory_limit' => $memoryLimitKb,
            ])->throw();
        } catch (ConnectionException $exception) {
            throw new CodeRunnerException('The code runner is unreachable.', 0, $exception);
        } catch (RequestException $exception) {
            throw new CodeRunnerException('The code runner answered with HTTP '.$exception->response->status().'.', 0, $exception);
        }

        $data = $response->json();
        $statusId = is_array($data) ? (int) ($data['status']['id'] ?? 0) : 0;

        // 1 and 2 mean the result is not ready (wait=true was ignored); 13 is Judge0's own failure.
        if ($statusId < 3 || $statusId === self::STATUS_INTERNAL_ERROR) {
            throw new CodeRunnerException('The code runner returned no result.');
        }

        $verdict = match (true) {
            $statusId === self::STATUS_TIME_LIMIT => 'time_limit',
            $statusId === self::STATUS_COMPILE_ERROR => 'compile_error',
            $statusId >= 7 => 'runtime_error',
            default => 'ok',
        };

        $stderr = $this->decode($data['stderr'] ?? null);
        if ($stderr === '' && $verdict === 'runtime_error') {
            // e.g. "Runtime Error (NZEC)" when the program printed nothing to stderr.
            $stderr = trim($this->decode($data['message'] ?? null) ?: (string) ($data['status']['description'] ?? ''));
        }

        return [
            'verdict' => $verdict,
            'stdout' => $this->decode($data['stdout'] ?? null),
            'stderr' => $stderr,
            'compile_output' => $this->decode($data['compile_output'] ?? null),
            'time_ms' => isset($data['time']) && is_numeric($data['time']) ? (int) round((float) $data['time'] * 1000) : null,
            'memory_kb' => isset($data['memory']) && is_numeric($data['memory']) ? (int) $data['memory'] : null,
        ];
    }

    public function check(): array
    {
        $available = collect($this->languages())->pluck('id')->all();
        $missing = collect(config('codinity.languages'))
            ->filter(fn (array $language) => ! in_array($language['judge0_language_id'] ?? null, $available, true))
            ->pluck('label')
            ->values()
            ->all();

        return ['missing' => $missing, 'available' => count($available)];
    }

    /** @return array<int, array{id: int, name: string}> */
    public function languages(): array
    {
        try {
            $list = $this->client()->get($this->url('/languages'))->throw()->json();
        } catch (ConnectionException $exception) {
            throw new CodeRunnerException('The code runner is unreachable.', 0, $exception);
        } catch (RequestException $exception) {
            throw new CodeRunnerException('The code runner answered with HTTP '.$exception->response->status().'.', 0, $exception);
        }

        if (! is_array($list)) {
            throw new CodeRunnerException('The code runner returned an unexpected language list.');
        }

        return collect($list)
            ->filter(fn ($item) => is_array($item) && isset($item['id']))
            ->map(fn (array $item) => ['id' => (int) $item['id'], 'name' => (string) ($item['name'] ?? '')])
            ->values()
            ->all();
    }

    private function client(): PendingRequest
    {
        return Http::withHeaders(JudgeSettings::headers())
            ->acceptJson()
            ->asJson()
            ->timeout((int) config('codinity.judge.http_timeout', 30));
    }

    private function url(string $path): string
    {
        $base = JudgeSettings::baseUrl();
        if ($base === null) {
            throw new CodeRunnerException('The code runner is not configured.');
        }

        return $base.$path;
    }

    private function decode(?string $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        $decoded = base64_decode($value, false);

        return $decoded === false ? '' : $decoded;
    }
}
