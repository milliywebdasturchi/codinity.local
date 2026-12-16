<?php

namespace App\Services;

/**
 * Runs one program in an isolated environment.
 *
 * execute() returns:
 *  - verdict: ok | compile_error | runtime_error | time_limit
 *  - stdout, stderr, compile_output: string
 *  - time_ms, memory_kb: ?int
 *
 * It throws CodeRunnerException when the runner itself is unavailable or misbehaves.
 */
interface CodeRunner
{
    public function isConfigured(): bool;

    /**
     * @param  string  $language  key of config('codinity.languages'), e.g. "php"
     * @return array{verdict: string, stdout: string, stderr: string, compile_output: string, time_ms: ?int, memory_kb: ?int}
     */
    public function execute(string $language, string $source, string $stdin, int $timeLimitMs, int $memoryLimitKb): array;

    /**
     * Labels of the languages in config('codinity.languages') the service cannot run, and how many
     * languages/runtimes it offers in total. Throws CodeRunnerException when unreachable.
     *
     * @return array{missing: array<int, string>, available: int}
     */
    public function check(): array;
}
