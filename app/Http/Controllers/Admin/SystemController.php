<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Role;
use App\Models\Setting;
use App\Models\TranslationOverride;
use App\Services\CodeRunner;
use App\Services\CodeRunnerException;
use App\Services\JudgeSettings;
use App\Services\OAuthService;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\View\View;

class SystemController extends Controller
{
    public function roles(): View
    {
        return view('admin.roles', [
            'roles' => Role::where('slug', '!=', 'administrator')->orderBy('id')->get(),
            'permissions' => config('codinity.permissions'),
        ]);
    }

    public function updateRole(Request $request, Role $role): RedirectResponse
    {
        abort_if($role->slug === 'administrator', 403);
        $data = $request->validate([
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', 'distinct', 'in:'.implode(',', config('codinity.permissions'))],
        ]);

        $role->forceFill(['permissions' => array_values($data['permissions'] ?? [])])->save();
        AuditLog::record($request->user(), 'role.permissions', $role);

        return back()->with('status', __('ui.admin_saved'));
    }

    public function settings(): View
    {
        return view('admin.settings', ['values' => Setting::pluck('value', 'key')]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'contact_email' => ['nullable', 'email', 'max:255'],
            'announcement_uz' => ['nullable', 'string', 'max:500'],
            'announcement_ru' => ['nullable', 'string', 'max:500'],
            'registration_enabled' => ['required', 'in:0,1'],
            'auto_publish_challenges' => ['required', 'in:0,1'],
        ]);

        foreach ($data as $key => $value) {
            $setting = Setting::updateOrCreate(['key' => $key], ['value' => $value]);
            if ($setting->wasRecentlyCreated || $setting->wasChanged()) {
                AuditLog::create(['user_id' => $request->user()->id, 'action' => 'setting.'.$key]);
            }
        }

        return back()->with('status', __('ui.admin_saved'));
    }

    public function oauth(): View
    {
        $providers = [];
        foreach (OAuthService::FIELDS as $provider => $fields) {
            $providers[$provider] = [
                'enabled' => Setting::read(OAuthService::key($provider, 'enabled')) === '1',
                'configured' => OAuthService::isConfigured($provider),
                'redirect_uri' => OAuthService::redirectUri($provider),
                'fields' => collect($fields)->map(fn (bool $secret, string $field) => [
                    'secret' => $secret,
                    // Secrets are never sent back to the browser.
                    'value' => $secret ? '' : (OAuthService::value($provider, $field) ?? ''),
                    'set' => OAuthService::value($provider, $field) !== null,
                ])->all(),
            ];
        }

        return view('admin.oauth', ['providers' => $providers]);
    }

    public function updateOauth(Request $request): RedirectResponse
    {
        $rules = [];
        foreach (OAuthService::FIELDS as $provider => $fields) {
            $rules[$provider.'_enabled'] = ['required', 'in:0,1'];
            foreach (array_keys($fields) as $field) {
                $rules[$provider.'_'.$field] = ['nullable', 'string', 'max:'.($field === 'private_key' ? 4000 : 500)];
            }
        }
        $data = $request->validate($rules);

        if (filled($data['apple_private_key'] ?? null)
            && openssl_pkey_get_private(trim($data['apple_private_key'])) === false) {
            return back()->withInput($request->except(['google_client_secret', 'github_client_secret', 'apple_private_key']))
                ->withErrors(['apple_private_key' => __('ui.oauth_invalid_key')]);
        }

        $notConfigured = [];
        foreach (OAuthService::FIELDS as $provider => $fields) {
            foreach ($fields as $field => $secret) {
                $value = trim((string) ($data[$provider.'_'.$field] ?? ''));
                // A blank secret keeps the stored one; plain fields can be cleared.
                if ($value === '' && $secret) {
                    continue;
                }

                Setting::updateOrCreate(
                    ['key' => OAuthService::key($provider, $field)],
                    ['value' => $value === '' ? null : ($secret ? Crypt::encryptString($value) : $value)]
                );
            }

            $enable = $data[$provider.'_enabled'] === '1';
            if ($enable && ! OAuthService::isConfigured($provider)) {
                $enable = false;
                $notConfigured[] = ucfirst($provider);
            }

            $setting = Setting::updateOrCreate(['key' => OAuthService::key($provider, 'enabled')], ['value' => $enable ? '1' : '0']);
            if ($setting->wasRecentlyCreated || $setting->wasChanged()) {
                AuditLog::create(['user_id' => $request->user()->id, 'action' => 'oauth.'.$provider.($enable ? '.enabled' : '.disabled')]);
            }
        }

        $response = back()->with('status', __('ui.admin_saved'));

        return $notConfigured === []
            ? $response
            : $response->withErrors(['oauth' => __('ui.oauth_needs_credentials', ['providers' => implode(', ', $notConfigured)])]);
    }

    public function judge(): View
    {
        return view('admin.judge', [
            'values' => [
                'base_url' => JudgeSettings::baseUrl() ?? '',
                'auth_mode' => JudgeSettings::authMode(),
                'rapidapi_host' => JudgeSettings::rapidApiHost() ?? '',
                'driver' => JudgeSettings::driver(),
                'piston_url' => JudgeSettings::pistonUrl() ?? '',
            ],
            'drivers' => JudgeSettings::DRIVERS,
            'authModes' => JudgeSettings::AUTH_MODES,
            'hasKey' => JudgeSettings::hasApiKey(),
            'hasPistonToken' => JudgeSettings::hasPistonToken(),
            'configured' => JudgeSettings::isConfigured(),
            'languages' => config('codinity.languages'),
        ]);
    }

    public function updateJudge(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'driver' => ['nullable', 'in:'.implode(',', JudgeSettings::DRIVERS)],
            'base_url' => ['nullable', 'url:http,https', 'max:500'],
            'auth_mode' => ['required', 'in:'.implode(',', JudgeSettings::AUTH_MODES)],
            'api_key' => ['nullable', 'string', 'max:500'],
            'rapidapi_host' => ['nullable', 'string', 'max:200'],
            'clear_api_key' => ['nullable', 'boolean'],
            'piston_url' => ['nullable', 'url:http,https', 'max:500'],
            'piston_token' => ['nullable', 'string', 'max:500'],
            'clear_piston_token' => ['nullable', 'boolean'],
        ]);

        $driver = $data['driver'] ?? JudgeSettings::driver();
        $key = trim((string) ($data['api_key'] ?? ''));
        $host = trim((string) ($data['rapidapi_host'] ?? ''));
        $willHaveKey = $key !== '' || (JudgeSettings::hasApiKey() && ! $request->boolean('clear_api_key'));
        $pistonToken = trim((string) ($data['piston_token'] ?? ''));

        // Only the chosen runner's fields have to be complete.
        if ($driver === 'judge0') {
            if (in_array($data['auth_mode'], ['rapidapi', 'token'], true) && ! $willHaveKey) {
                return back()->withInput($request->except(['api_key', 'piston_token']))->withErrors(['api_key' => __('ui.judge_key_required')]);
            }
            if ($data['auth_mode'] === 'rapidapi' && $host === '') {
                return back()->withInput($request->except(['api_key', 'piston_token']))->withErrors(['rapidapi_host' => __('ui.judge_host_required')]);
            }
        } elseif (blank($data['piston_url'] ?? null)) {
            return back()->withInput($request->except(['api_key', 'piston_token']))->withErrors(['piston_url' => __('ui.piston_url_required')]);
        }

        Setting::updateOrCreate(['key' => JudgeSettings::KEY_DRIVER], ['value' => $driver]);
        // An empty Piston address (only possible while Judge0 is chosen) leaves the stored one alone.
        if (filled($data['piston_url'] ?? null)) {
            Setting::updateOrCreate(['key' => JudgeSettings::KEY_PISTON_URL], ['value' => rtrim(trim($data['piston_url']), '/')]);
        }
        if ($pistonToken !== '') {
            Setting::updateOrCreate(['key' => JudgeSettings::KEY_PISTON_TOKEN], ['value' => Crypt::encryptString($pistonToken)]);
        } elseif ($request->boolean('clear_piston_token')) {
            Setting::updateOrCreate(['key' => JudgeSettings::KEY_PISTON_TOKEN], ['value' => null]);
        }

        Setting::updateOrCreate(['key' => JudgeSettings::KEY_URL], ['value' => filled($data['base_url'] ?? null) ? rtrim(trim($data['base_url']), '/') : null]);
        Setting::updateOrCreate(['key' => JudgeSettings::KEY_MODE], ['value' => $data['auth_mode']]);
        Setting::updateOrCreate(['key' => JudgeSettings::KEY_HOST], ['value' => $host === '' ? null : $host]);

        // A blank key keeps the stored one; the secret is never sent back to the browser.
        if ($key !== '') {
            Setting::updateOrCreate(['key' => JudgeSettings::KEY_API_KEY], ['value' => Crypt::encryptString($key)]);
        } elseif ($request->boolean('clear_api_key')) {
            Setting::updateOrCreate(['key' => JudgeSettings::KEY_API_KEY], ['value' => null]);
        }

        AuditLog::create(['user_id' => $request->user()->id, 'action' => 'judge.settings']);

        return back()->with('status', __('ui.admin_saved'));
    }

    /** "Test the connection": asks the runner for its language list and checks the configured language ids. */
    public function testJudge(CodeRunner $runner): RedirectResponse
    {
        if (! $runner->isConfigured()) {
            return back()->with('judge_test', ['ok' => false, 'message' => __('ui.judge_not_configured')]);
        }

        try {
            $result = $runner->check();
        } catch (CodeRunnerException $exception) {
            report($exception);

            return back()->with('judge_test', ['ok' => false, 'message' => __('ui.judge_test_failed')]);
        }

        $missing = $result['missing'];
        $hint = JudgeSettings::driver() === 'piston' ? 'ui.piston_test_missing' : 'ui.judge_test_missing';

        return back()->with('judge_test', [
            'ok' => $missing === [],
            'message' => $missing === []
                ? __('ui.judge_test_ok', ['count' => $result['available']])
                : __($hint, ['languages' => implode(', ', $missing)]),
        ]);
    }

    public function translations(Request $request): View
    {
        $filters = $request->validate([
            'locale' => ['nullable', 'in:uz,ru'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $locale = $filters['locale'] ?? 'uz';
        $term = mb_strtolower($filters['q'] ?? '');

        $lines = $term === '' ? [] : collect(Arr::dot(trans('ui', [], $locale)))
            ->filter(fn ($value, $key) => str_contains(mb_strtolower($key.' '.$value), $term))
            ->take(30)
            ->all();

        return view('admin.translations', [
            'locale' => $locale,
            'term' => $filters['q'] ?? '',
            'lines' => $lines,
            'overrides' => TranslationOverride::where('locale', $locale)->orderBy('key')->get(),
        ]);
    }

    public function updateTranslation(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'locale' => ['required', 'in:uz,ru'],
            'key' => ['required', 'string', 'max:150'],
            'value' => ['nullable', 'string', 'max:3000'],
        ]);
        abort_unless(array_key_exists($data['key'], Arr::dot(trans('ui', [], $data['locale']))), 404);

        $match = Arr::only($data, ['locale', 'key']);
        // An empty value restores the text from the language file.
        if (($data['value'] ?? '') === '') {
            TranslationOverride::where($match)->delete();
        } else {
            TranslationOverride::updateOrCreate($match, ['value' => $data['value']]);
        }
        app('translator')->setLoaded([]);
        AuditLog::create(['user_id' => $request->user()->id, 'action' => 'translation.'.$data['locale']]);

        return back()->with('status', __('ui.admin_saved'));
    }
}
