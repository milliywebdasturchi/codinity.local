<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\Setting;
use App\Models\SocialAccount;
use App\Models\User;
use App\Services\OAuthService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OAuthController extends Controller
{
    public function __construct(private readonly OAuthService $oauth)
    {
    }

    public function redirect(Request $request, string $provider): RedirectResponse
    {
        if (! OAuthService::isEnabled($provider)) {
            return $this->fail(__('ui.oauth_unavailable'));
        }

        $nonce = OAuthService::nonce();
        $request->session()->put('oauth.nonce.'.$provider, $nonce);

        return redirect()->away($this->oauth->authorizationUrl($provider, $this->oauth->makeState($provider, $nonce), $nonce));
    }

    public function callback(Request $request, string $provider): RedirectResponse
    {
        if (! OAuthService::isEnabled($provider)) {
            return $this->fail(__('ui.oauth_unavailable'));
        }

        $nonce = $this->oauth->readState($request->input('state'), $provider);
        $sessionNonce = $request->session()->pull('oauth.nonce.'.$provider);

        // Apple answers with a cross-site POST, so the session cookie may be missing there.
        $bound = $provider === 'apple' ? ($sessionNonce === null || $sessionNonce === $nonce) : $sessionNonce === $nonce;

        if ($nonce === null || ! $bound || $request->filled('error') || ! $request->filled('code')) {
            return $this->fail(__('ui.oauth_failed'));
        }

        try {
            $appleUser = $provider === 'apple' ? json_decode((string) $request->input('user'), true) : null;
            $profile = $this->oauth->fetchProfile($provider, (string) $request->input('code'), $nonce, is_array($appleUser) ? $appleUser : null);
        } catch (\Throwable $exception) {
            report($exception);

            return $this->fail(__('ui.oauth_failed'));
        }

        if ($profile['id'] === '') {
            return $this->fail(__('ui.oauth_failed'));
        }

        $account = SocialAccount::where('provider', $provider)->where('provider_user_id', $profile['id'])->first();
        $user = $account?->user;

        if (! $user) {
            if (! $profile['email'] || ! $profile['email_verified']) {
                return $this->fail(__('ui.oauth_no_email'));
            }

            $user = User::where('email', $profile['email'])->first();

            if (! $user) {
                if (Setting::read('registration_enabled') === '0') {
                    return $this->fail(__('ui.registration_closed'));
                }

                $user = $this->createUser($profile);
                event(new Registered($user));
            }

            // The provider vouched for this address, so the account counts as verified.
            if ($user->email_verified_at === null) {
                $user->forceFill(['email_verified_at' => now()])->save();
            }

            SocialAccount::updateOrCreate(
                ['user_id' => $user->id, 'provider' => $provider],
                ['provider_user_id' => $profile['id'], 'email' => $profile['email']]
            );
        }

        if ($user->blocked_at !== null) {
            return $this->fail(__('ui.oauth_blocked'));
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect()->intended($user->homeRoute());
    }

    private function fail(string $message): RedirectResponse
    {
        return redirect()->route('login')->withErrors(['oauth' => $message]);
    }

    /** @param array<string, mixed> $profile */
    private function createUser(array $profile): User
    {
        return DB::transaction(function () use ($profile) {
            $first = trim((string) ($profile['first_name'] ?: Str::before($profile['email'], '@')));
            $last = trim((string) ($profile['last_name'] ?? ''));

            $user = User::create([
                'first_name' => Str::limit($first, 100, ''),
                'last_name' => Str::limit($last, 100, ''),
                'name' => Str::limit(trim($first.' '.$last), 250, ''),
                'username' => $this->uniqueUsername($profile['username'] ?: Str::before($profile['email'], '@')),
                'email' => $profile['email'],
                'password' => Str::random(40),
            ]);

            $user->forceFill(['locale' => app()->getLocale()])->save();
            $user->profile()->create();
            $user->roles()->attach(Role::firstOrCreate(['slug' => 'member'], ['name' => 'Member / Developer']));

            return $user;
        });
    }

    private function uniqueUsername(string $seed): string
    {
        $base = Str::of(Str::ascii($seed))->lower()->replaceMatches('/[^a-z0-9_-]+/', '_')->trim('_-')->limit(24, '')->toString();
        $base = strlen($base) >= 3 ? $base : 'user_'.$base;
        $username = $base;

        while (User::where('username', $username)->exists()) {
            $username = $base.random_int(100, 99999);
        }

        return $username;
    }
}
