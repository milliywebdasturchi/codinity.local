<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Crypt;

/**
 * Connection settings of the code runner (Judge0 or Piston). Managed by administrators in the
 * settings table, like the OAuth credentials; the API key is stored encrypted.
 * config('codinity.judge') (.env) is only a fallback.
 */
class JudgeSettings
{
    public const AUTH_MODES = ['none', 'rapidapi', 'token'];

    public const DRIVERS = ['judge0', 'piston'];

    public const KEY_DRIVER = 'judge_driver';

    public const KEY_PISTON_URL = 'piston_base_url';

    public const KEY_PISTON_TOKEN = 'piston_token';

    public const KEY_URL = 'judge_base_url';

    public const KEY_MODE = 'judge_auth_mode';

    public const KEY_API_KEY = 'judge_api_key';

    public const KEY_HOST = 'judge_rapidapi_host';

    public static function baseUrl(): ?string
    {
        $url = trim((string) (Setting::read(self::KEY_URL) ?: config('codinity.judge.base_url')));

        return $url === '' ? null : rtrim($url, '/');
    }

    public static function authMode(): string
    {
        $mode = Setting::read(self::KEY_MODE) ?: config('codinity.judge.auth_mode');

        return in_array($mode, self::AUTH_MODES, true) ? $mode : 'none';
    }

    public static function apiKey(): ?string
    {
        $stored = Setting::read(self::KEY_API_KEY);
        if ($stored !== null && $stored !== '') {
            try {
                return Crypt::decryptString($stored);
            } catch (\Throwable) {
                return null;
            }
        }

        return config('codinity.judge.api_key') ?: null;
    }

    public static function hasApiKey(): bool
    {
        return self::apiKey() !== null;
    }

    public static function rapidApiHost(): ?string
    {
        $host = trim((string) (Setting::read(self::KEY_HOST) ?: config('codinity.judge.rapidapi_host')));

        return $host === '' ? null : $host;
    }

    /** Active runner: judge0 (default) or piston. The admin setting wins over CODE_RUNNER_DRIVER. */
    public static function driver(): string
    {
        $driver = Setting::read(self::KEY_DRIVER) ?: config('codinity.runner.driver');

        return in_array($driver, self::DRIVERS, true) ? $driver : 'judge0';
    }

    public static function pistonUrl(): ?string
    {
        $url = trim((string) (Setting::read(self::KEY_PISTON_URL) ?: config('codinity.piston.base_url')));

        return $url === '' ? null : rtrim($url, '/');
    }

    public static function pistonToken(): ?string
    {
        $stored = Setting::read(self::KEY_PISTON_TOKEN);
        if ($stored !== null && $stored !== '') {
            try {
                return Crypt::decryptString($stored);
            } catch (\Throwable) {
                return null;
            }
        }

        return config('codinity.piston.token') ?: null;
    }

    public static function hasPistonToken(): bool
    {
        return self::pistonToken() !== null;
    }

    /** @return array<string, string> */
    public static function pistonHeaders(): array
    {
        $token = self::pistonToken();

        return $token === null ? [] : ['Authorization' => $token];
    }

    /** The active runner can be used. */
    public static function isConfigured(): bool
    {
        return self::driver() === 'piston' ? self::pistonUrl() !== null : self::isJudge0Configured();
    }

    /** Judge0: an address is set and the chosen auth mode has what it needs. */
    public static function isJudge0Configured(): bool
    {
        if (self::baseUrl() === null) {
            return false;
        }

        return match (self::authMode()) {
            'rapidapi' => self::apiKey() !== null && self::rapidApiHost() !== null,
            'token' => self::apiKey() !== null,
            default => true,
        };
    }

    /** @return array<string, string> */
    public static function headers(): array
    {
        return match (self::authMode()) {
            'rapidapi' => ['X-RapidAPI-Key' => (string) self::apiKey(), 'X-RapidAPI-Host' => (string) self::rapidApiHost()],
            'token' => ['X-Auth-Token' => (string) self::apiKey()],
            default => [],
        };
    }
}
