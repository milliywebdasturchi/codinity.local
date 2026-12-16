<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Minimal OAuth 2.0 / OpenID Connect client for Google, GitHub and Apple.
 * Credentials are managed by administrators and kept in the settings table;
 * secrets are stored encrypted.
 */
class OAuthService
{
    public const PROVIDERS = ['google', 'github', 'apple'];

    /** Setting fields per provider. "secret" fields are encrypted at rest. */
    public const FIELDS = [
        'google' => ['client_id' => false, 'client_secret' => true],
        'github' => ['client_id' => false, 'client_secret' => true],
        'apple' => ['client_id' => false, 'team_id' => false, 'key_id' => false, 'private_key' => true],
    ];

    public static function key(string $provider, string $field): string
    {
        return 'oauth_'.$provider.'_'.$field;
    }

    public static function value(string $provider, string $field): ?string
    {
        $stored = Setting::read(self::key($provider, $field));
        if ($stored === null || $stored === '') {
            return null;
        }

        if (self::FIELDS[$provider][$field] ?? false) {
            try {
                return Crypt::decryptString($stored);
            } catch (\Throwable) {
                return null;
            }
        }

        return $stored;
    }

    public static function isEnabled(string $provider): bool
    {
        return in_array($provider, self::PROVIDERS, true)
            && Setting::read(self::key($provider, 'enabled')) === '1'
            && self::isConfigured($provider);
    }

    public static function isConfigured(string $provider): bool
    {
        foreach (array_keys(self::FIELDS[$provider]) as $field) {
            if (self::value($provider, $field) === null) {
                return false;
            }
        }

        return true;
    }

    public static function redirectUri(string $provider): string
    {
        return route('oauth.callback', $provider);
    }

    /** A signed, expiring state token; it survives Apple's cross-site POST where the session cookie is not sent. */
    public function makeState(string $provider, string $nonce): string
    {
        return Crypt::encryptString(json_encode([
            'p' => $provider,
            'n' => $nonce,
            'e' => now()->addMinutes(10)->timestamp,
        ]));
    }

    public function readState(?string $state, string $provider): ?string
    {
        if (! $state) {
            return null;
        }

        try {
            $data = json_decode(Crypt::decryptString($state), true, 512, JSON_THROW_ON_ERROR);
        } catch (\Throwable) {
            return null;
        }

        if (($data['p'] ?? null) !== $provider || ($data['e'] ?? 0) < now()->timestamp) {
            return null;
        }

        return $data['n'] ?? null;
    }

    public function authorizationUrl(string $provider, string $state, string $nonce): string
    {
        $clientId = self::value($provider, 'client_id');
        $base = [
            'client_id' => $clientId,
            'redirect_uri' => self::redirectUri($provider),
            'response_type' => 'code',
            'state' => $state,
        ];

        return match ($provider) {
            'google' => 'https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query($base + [
                'scope' => 'openid email profile',
                'prompt' => 'select_account',
            ]),
            'github' => 'https://github.com/login/oauth/authorize?'.http_build_query($base + [
                'scope' => 'read:user user:email',
            ]),
            'apple' => 'https://appleid.apple.com/auth/authorize?'.http_build_query($base + [
                'response_mode' => 'form_post',
                'scope' => 'name email',
                'nonce' => $nonce,
            ], '', '&', PHP_QUERY_RFC3986),
        };
    }

    /**
     * Exchanges the code and returns a normalised profile:
     * id, email, email_verified, first_name, last_name, username.
     *
     * @return array<string, mixed>
     */
    public function fetchProfile(string $provider, string $code, string $nonce, ?array $appleUser = null): array
    {
        return match ($provider) {
            'google' => $this->google($code),
            'github' => $this->github($code),
            'apple' => $this->apple($code, $nonce, $appleUser),
        };
    }

    private function google(string $code): array
    {
        $token = Http::asForm()->acceptJson()->post('https://oauth2.googleapis.com/token', [
            'client_id' => self::value('google', 'client_id'),
            'client_secret' => self::value('google', 'client_secret'),
            'redirect_uri' => self::redirectUri('google'),
            'grant_type' => 'authorization_code',
            'code' => $code,
        ])->throw()->json('access_token');

        $info = Http::withToken($token)->acceptJson()
            ->get('https://openidconnect.googleapis.com/v1/userinfo')->throw()->json();

        return [
            'id' => (string) ($info['sub'] ?? ''),
            'email' => $info['email'] ?? null,
            'email_verified' => (bool) ($info['email_verified'] ?? false),
            'first_name' => $info['given_name'] ?? ($info['name'] ?? null),
            'last_name' => $info['family_name'] ?? null,
            'username' => null,
        ];
    }

    private function github(string $code): array
    {
        $token = Http::asForm()->acceptJson()->post('https://github.com/login/oauth/access_token', [
            'client_id' => self::value('github', 'client_id'),
            'client_secret' => self::value('github', 'client_secret'),
            'redirect_uri' => self::redirectUri('github'),
            'code' => $code,
        ])->throw()->json('access_token');

        if (! $token) {
            throw new RuntimeException('GitHub returned no access token.');
        }

        $headers = ['Accept' => 'application/vnd.github+json', 'User-Agent' => 'Codinity'];
        $user = Http::withToken($token)->withHeaders($headers)->get('https://api.github.com/user')->throw()->json();
        $emails = Http::withToken($token)->withHeaders($headers)->get('https://api.github.com/user/emails')->json() ?: [];

        $primary = collect($emails)->first(fn ($mail) => ($mail['primary'] ?? false) && ($mail['verified'] ?? false))
            ?? collect($emails)->first(fn ($mail) => $mail['verified'] ?? false);

        [$first, $last] = array_pad(explode(' ', trim($user['name'] ?? ''), 2), 2, null);

        return [
            'id' => (string) ($user['id'] ?? ''),
            'email' => $primary['email'] ?? null,
            'email_verified' => $primary !== null,
            'first_name' => $first ?: ($user['login'] ?? null),
            'last_name' => $last,
            'username' => $user['login'] ?? null,
        ];
    }

    private function apple(string $code, string $nonce, ?array $appleUser): array
    {
        $response = Http::asForm()->acceptJson()->post('https://appleid.apple.com/auth/token', [
            'client_id' => self::value('apple', 'client_id'),
            'client_secret' => $this->appleClientSecret(),
            'redirect_uri' => self::redirectUri('apple'),
            'grant_type' => 'authorization_code',
            'code' => $code,
        ])->throw()->json();

        // The id_token comes straight from Apple's token endpoint over TLS (OIDC Core 3.1.3.7),
        // so its claims are checked instead of re-verifying the signature.
        $parts = explode('.', $response['id_token'] ?? '');
        $claims = count($parts) === 3 ? json_decode($this->base64UrlDecode($parts[1]), true) : null;

        if (! is_array($claims)
            || ($claims['iss'] ?? null) !== 'https://appleid.apple.com'
            || ($claims['aud'] ?? null) !== self::value('apple', 'client_id')
            || ($claims['exp'] ?? 0) < now()->timestamp
            || ! hash_equals($nonce, (string) ($claims['nonce'] ?? ''))) {
            throw new RuntimeException('Invalid Apple identity token.');
        }

        return [
            'id' => (string) ($claims['sub'] ?? ''),
            'email' => $claims['email'] ?? null,
            'email_verified' => filter_var($claims['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN),
            // Apple sends the name only on the very first authorisation.
            'first_name' => $appleUser['name']['firstName'] ?? null,
            'last_name' => $appleUser['name']['lastName'] ?? null,
            'username' => null,
        ];
    }

    /** Apple wants the client secret to be an ES256 JWT signed with the team's .p8 key. */
    private function appleClientSecret(): string
    {
        $header = ['alg' => 'ES256', 'kid' => self::value('apple', 'key_id'), 'typ' => 'JWT'];
        $payload = [
            'iss' => self::value('apple', 'team_id'),
            'iat' => now()->timestamp,
            'exp' => now()->addMinutes(5)->timestamp,
            'aud' => 'https://appleid.apple.com',
            'sub' => self::value('apple', 'client_id'),
        ];

        $input = $this->base64UrlEncode(json_encode($header)).'.'.$this->base64UrlEncode(json_encode($payload));
        $key = openssl_pkey_get_private(self::value('apple', 'private_key'));

        if ($key === false || ! openssl_sign($input, $der, $key, OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('Apple private key is not valid.');
        }

        return $input.'.'.$this->base64UrlEncode($this->derToRaw($der));
    }

    /** Converts an ASN.1 DER ECDSA signature into the fixed 64-byte R||S form JWT needs. */
    private function derToRaw(string $der): string
    {
        $offset = 3; // 0x30 len 0x02
        if (ord($der[1]) & 0x80) {
            $offset += ord($der[1]) & 0x7F;
        }

        $rLength = ord($der[$offset]);
        $r = substr($der, $offset + 1, $rLength);
        $offset += 1 + $rLength + 1;
        $sLength = ord($der[$offset]);
        $s = substr($der, $offset + 1, $sLength);

        return str_pad(ltrim($r, "\0"), 32, "\0", STR_PAD_LEFT).str_pad(ltrim($s, "\0"), 32, "\0", STR_PAD_LEFT);
    }

    private function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    private function base64UrlDecode(string $value): string
    {
        return base64_decode(strtr($value, '-_', '+/')) ?: '';
    }

    public static function nonce(): string
    {
        return Str::random(32);
    }
}
