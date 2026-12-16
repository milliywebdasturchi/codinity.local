@extends('layouts.app')

@section('title', __('ui.admin_judge'))

@section('content')
    <section class="page">
        @include('admin.partials.heading', ['title' => __('ui.admin_judge')])
        <p class="mt-2 max-w-3xl text-sm text-slate-500">{{ __('ui.judge_intro') }}</p>

        <div class="mt-4 max-w-3xl space-y-4">
            @if (session('judge_test'))
                @php($test = session('judge_test'))
                <div class="rounded-lg border px-4 py-3 text-sm {{ $test['ok'] ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-amber-200 bg-amber-50 text-amber-900' }}" role="status">{{ $test['message'] }}</div>
            @endif

            <form method="POST" action="{{ route('admin.judge.update') }}" class="space-y-4">
                @csrf
                @method('PUT')
                @include('auth.partials.form-errors')

                @php($activeDriver = old('driver', $values['driver']))
                <div class="panel">
                    <div class="space-y-2 p-5">
                        <label class="label" for="judge_driver">{{ __('ui.judge_driver') }}</label>
                        <select id="judge_driver" name="driver" class="field mt-1.5">
                            @foreach ($drivers as $driver)
                                <option value="{{ $driver }}" @selected($activeDriver === $driver)>{{ __('ui.judge_driver_'.$driver) }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="panel" data-driver-panel="piston" @if ($activeDriver !== 'piston') hidden @endif>
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-5 py-4">
                        <h2 class="font-semibold text-slate-900">Piston</h2>
                        @if ($configured && $values['driver'] === 'piston')
                            <span class="chip border-emerald-200 bg-emerald-50 text-emerald-700">{{ __('ui.judge_status_ready') }}</span>
                        @else
                            <span class="chip chip-peach">{{ __('ui.judge_status_setup') }}</span>
                        @endif
                    </div>
                    <div class="space-y-4 p-5">
                        <div>
                            <label class="label" for="piston_url">{{ __('ui.piston_url') }}</label>
                            <input id="piston_url" type="url" name="piston_url" value="{{ old('piston_url', $values['piston_url']) }}" placeholder="http://127.0.0.1:2000" autocomplete="off" class="field mt-1.5 font-mono text-xs">
                        </div>
                        <div>
                            <label class="label" for="piston_token">{{ __('ui.piston_token') }}</label>
                            <input id="piston_token" type="password" name="piston_token" autocomplete="new-password" placeholder="{{ $hasPistonToken ? __('ui.oauth_secret_saved') : '' }}" class="field mt-1.5">
                            @if ($hasPistonToken)
                                <p class="mt-1.5 text-xs text-slate-500">{{ __('ui.oauth_secret_keep') }}</p>
                                <label class="mt-2 flex items-center gap-2 text-xs text-slate-600">
                                    <input type="checkbox" name="clear_piston_token" value="1" class="rounded border-slate-300">
                                    {{ __('ui.judge_clear_key') }}
                                </label>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="panel" data-driver-panel="judge0" @if ($activeDriver !== 'judge0') hidden @endif>
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-5 py-4">
                        <h2 class="font-semibold text-slate-900">Judge0</h2>
                        @if ($configured && $values['driver'] === 'judge0')
                            <span class="chip border-emerald-200 bg-emerald-50 text-emerald-700">{{ __('ui.judge_status_ready') }}</span>
                        @else
                            <span class="chip chip-peach">{{ __('ui.judge_status_setup') }}</span>
                        @endif
                    </div>
                    <div class="space-y-4 p-5">
                        <div>
                            <label class="label" for="judge_base_url">{{ __('ui.judge_base_url') }}</label>
                            <input id="judge_base_url" type="url" name="base_url" value="{{ old('base_url', $values['base_url']) }}" placeholder="https://judge0-ce.p.rapidapi.com" autocomplete="off" class="field mt-1.5 font-mono text-xs">
                        </div>
                        <div>
                            <label class="label" for="judge_auth_mode">{{ __('ui.judge_auth_mode') }}</label>
                            <select id="judge_auth_mode" name="auth_mode" class="field mt-1.5">
                                @foreach ($authModes as $mode)
                                    <option value="{{ $mode }}" @selected(old('auth_mode', $values['auth_mode']) === $mode)>{{ __('ui.judge_auth_'.$mode) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="label" for="judge_api_key">{{ __('ui.judge_api_key') }}</label>
                            <input id="judge_api_key" type="password" name="api_key" autocomplete="new-password" placeholder="{{ $hasKey ? __('ui.oauth_secret_saved') : '' }}" class="field mt-1.5">
                            @if ($hasKey)
                                <p class="mt-1.5 text-xs text-slate-500">{{ __('ui.oauth_secret_keep') }}</p>
                                <label class="mt-2 flex items-center gap-2 text-xs text-slate-600">
                                    <input type="checkbox" name="clear_api_key" value="1" class="rounded border-slate-300">
                                    {{ __('ui.judge_clear_key') }}
                                </label>
                            @endif
                        </div>
                        <div>
                            <label class="label" for="judge_rapidapi_host">{{ __('ui.judge_rapidapi_host') }}</label>
                            <input id="judge_rapidapi_host" type="text" name="rapidapi_host" value="{{ old('rapidapi_host', $values['rapidapi_host']) }}" placeholder="judge0-ce.p.rapidapi.com" autocomplete="off" class="field mt-1.5 font-mono text-xs">
                        </div>
                    </div>
                </div>

                <div class="flex justify-end"><button class="btn-primary">{{ __('ui.admin_save') }}</button></div>
            </form>

            <div class="panel">
                <div class="space-y-3 p-5">
                    <h2 class="font-semibold text-slate-900">{{ __('ui.judge_test_title') }}</h2>
                    <p class="text-sm text-slate-500">{{ __('ui.judge_test_help') }}</p>
                    <form method="POST" action="{{ route('admin.judge.test') }}">
                        @csrf
                        <button type="submit" class="btn-secondary" @disabled(! $configured)>{{ __('ui.judge_test_button') }}</button>
                    </form>
                    <ul class="space-y-1 text-xs text-slate-500">
                        @foreach ($languages as $key => $language)
                            <li><span class="font-mono text-slate-700">{{ $language['label'] }}</span> - Judge0 ID {{ $language['judge0_language_id'] }}, Piston {{ $language['piston']['language'] ?? '-' }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <script>
        (function () {
            var select = document.getElementById('judge_driver');
            function sync() {
                document.querySelectorAll('[data-driver-panel]').forEach(function (panel) {
                    panel.hidden = panel.getAttribute('data-driver-panel') !== select.value;
                });
            }
            select.addEventListener('change', sync);
            sync();
        })();
    </script>
@endsection
