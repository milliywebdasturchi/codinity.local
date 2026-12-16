<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Setting;
use App\Models\SocialAccount;
use App\Models\User;
use App\Services\OAuthService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function enableGithub(): void
    {
        Setting::create(['key' => 'oauth_github_enabled', 'value' => '1']);
        Setting::create(['key' => 'oauth_github_client_id', 'value' => 'gh-id']);
        Setting::create(['key' => 'oauth_github_client_secret', 'value' => Crypt::encryptString('gh-secret')]);
    }

    private function fakeGithub(string $email = 'dev@example.com', bool $verified = true): void
    {
        Http::fake([
            'github.com/login/oauth/access_token' => Http::response(['access_token' => 'tok']),
            'api.github.com/user/emails' => Http::response([['email' => $email, 'primary' => true, 'verified' => $verified]]),
            'api.github.com/user' => Http::response(['id' => 4242, 'login' => 'octo-dev', 'name' => 'Octo Dev']),
        ]);
    }

    /** Starts the flow and returns the callback URL carrying a valid state. */
    private function startFlow(string $provider = 'github'): string
    {
        $location = $this->get(route('oauth.redirect', $provider))->assertRedirect()->headers->get('Location');
        parse_str(parse_url($location, PHP_URL_QUERY), $query);

        return route('oauth.callback', $provider).'?'.http_build_query(['code' => 'abc', 'state' => $query['state']]);
    }

    public function test_login_and_register_show_the_three_buttons(): void
    {
        foreach (['login', 'register'] as $page) {
            $this->get(route($page))->assertOk()->assertSee('Google')->assertSee('Apple')->assertSee('GitHub');
        }
    }

    public function test_disabled_provider_cannot_start(): void
    {
        $this->get(route('oauth.redirect', 'github'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_new_user_is_created_and_signed_in(): void
    {
        $this->enableGithub();
        $this->fakeGithub();

        $this->get($this->startFlow())->assertRedirect();

        $user = User::where('email', 'dev@example.com')->sole();
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->email_verified_at);
        $this->assertSame('octo-dev', $user->username);
        $this->assertTrue($user->hasRole('member'));
        $this->assertNotNull($user->profile);
        $this->assertDatabaseHas('social_accounts', ['user_id' => $user->id, 'provider' => 'github', 'provider_user_id' => '4242']);
    }

    public function test_existing_account_is_linked_by_verified_email(): void
    {
        $this->enableGithub();
        $this->fakeGithub('known@example.com');
        $existing = User::factory()->create(['email' => 'known@example.com']);

        $this->get($this->startFlow());

        $this->assertAuthenticatedAs($existing);
        $this->assertSame(1, User::count());
        $this->assertSame(1, SocialAccount::where('user_id', $existing->id)->count());
    }

    public function test_unverified_provider_email_is_refused(): void
    {
        $this->enableGithub();
        $this->fakeGithub('dev@example.com', false);

        $this->get($this->startFlow())->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertDatabaseCount('social_accounts', 0);
    }

    public function test_forged_state_is_refused(): void
    {
        $this->enableGithub();
        $this->fakeGithub();

        $this->get(route('oauth.callback', 'github').'?code=abc&state=forged')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_blocked_user_cannot_sign_in(): void
    {
        $this->enableGithub();
        $this->fakeGithub('blocked@example.com');
        User::factory()->create(['email' => 'blocked@example.com'])->forceFill(['blocked_at' => now()])->save();

        $this->get($this->startFlow())->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_registration_closed_blocks_new_oauth_accounts(): void
    {
        $this->enableGithub();
        $this->fakeGithub();
        Setting::create(['key' => 'registration_enabled', 'value' => '0']);

        $this->get($this->startFlow())->assertRedirect(route('login'));
        $this->assertDatabaseCount('social_accounts', 0);
    }

    public function test_apple_client_secret_is_a_valid_es256_jwt(): void
    {
        // On Windows PHP needs OPENSSL_CONF to point at an openssl.cnf for key generation.
        $options = getenv('OPENSSL_CONF') ? ['config' => getenv('OPENSSL_CONF')] : [];
        $key = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC] + $options);
        $this->assertNotFalse($key, 'OpenSSL could not generate a key (set OPENSSL_CONF).');
        openssl_pkey_export($key, $pem, null, $options);
        $public = openssl_pkey_get_details($key)['key'];

        foreach (['client_id' => 'com.example.web', 'team_id' => 'TEAM123456', 'key_id' => 'KEY1234567'] as $field => $value) {
            Setting::create(['key' => 'oauth_apple_'.$field, 'value' => $value]);
        }
        Setting::create(['key' => 'oauth_apple_private_key', 'value' => Crypt::encryptString($pem)]);

        $method = new \ReflectionMethod(OAuthService::class, 'appleClientSecret');
        $jwt = $method->invoke(new OAuthService());

        [$header, $payload, $signature] = explode('.', $jwt);
        $raw = base64_decode(strtr($signature, '-_', '+/'));
        $this->assertSame(64, strlen($raw));

        // Rebuild the DER form to check the signature with OpenSSL.
        $der = fn (string $int) => "\x02".chr(strlen($int = (ord($int[0]) & 0x80 ? "\0" : '').ltrim($int, "\0") ?: "\0")).$int;
        $body = $der(substr($raw, 0, 32)).$der(substr($raw, 32));
        $this->assertSame(1, openssl_verify($header.'.'.$payload, "\x30".chr(strlen($body)).$body, $public, OPENSSL_ALGO_SHA256));

        $claims = json_decode(base64_decode(strtr($payload, '-_', '+/')), true);
        $this->assertSame('TEAM123456', $claims['iss']);
        $this->assertSame('com.example.web', $claims['sub']);
    }

    public function test_admin_can_save_credentials_and_secrets_stay_encrypted(): void
    {
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('slug', 'administrator')->value('id'));

        $this->actingAs($admin)->get(route('admin.oauth.edit'))->assertOk()->assertSee('Redirect URI');

        $this->actingAs($admin)->put(route('admin.oauth.update'), [
            'google_enabled' => '1', 'google_client_id' => 'g-id', 'google_client_secret' => 'g-secret',
            'github_enabled' => '1', 'github_client_id' => '', 'github_client_secret' => '',
            'apple_enabled' => '0',
        ])->assertRedirect();

        $this->assertTrue(OAuthService::isEnabled('google'));
        $this->assertSame('g-secret', OAuthService::value('google', 'client_secret'));
        $this->assertNotSame('g-secret', Setting::read('oauth_google_client_secret'));
        // GitHub had no credentials, so it could not be switched on.
        $this->assertFalse(OAuthService::isEnabled('github'));

        // A blank secret keeps the stored one.
        $this->actingAs($admin)->put(route('admin.oauth.update'), [
            'google_enabled' => '1', 'google_client_id' => 'g-id-2', 'google_client_secret' => '',
            'github_enabled' => '0', 'apple_enabled' => '0',
        ]);
        $this->assertSame('g-secret', OAuthService::value('google', 'client_secret'));
        $this->assertSame('g-id-2', OAuthService::value('google', 'client_id'));

        $this->actingAs(User::factory()->create())->get(route('admin.oauth.edit'))->assertForbidden();
    }
}
