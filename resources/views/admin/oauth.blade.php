@extends('layouts.app')

@section('title', __('ui.admin_oauth'))

@section('content')
    @php
        $labels = [
            'client_id' => __('ui.oauth_client_id'),
            'client_secret' => __('ui.oauth_client_secret'),
            'team_id' => __('ui.oauth_team_id'),
            'key_id' => __('ui.oauth_key_id'),
            'private_key' => __('ui.oauth_private_key'),
        ];
        $names = ['google' => 'Google', 'github' => 'GitHub', 'apple' => 'Apple'];
        $docs = [
            'google' => 'https://console.cloud.google.com/apis/credentials',
            'github' => 'https://github.com/settings/developers',
            'apple' => 'https://developer.apple.com/account/resources/identifiers/list/serviceId',
        ];
    @endphp
    <section class="page">
        @include('admin.partials.heading', ['title' => __('ui.admin_oauth')])
        <p class="mt-2 max-w-3xl text-sm text-slate-500">{{ __('ui.oauth_intro') }}</p>

        <form method="POST" action="{{ route('admin.oauth.update') }}" class="mt-4 max-w-3xl space-y-4">
            @csrf
            @method('PUT')
            @include('auth.partials.form-errors')

            @foreach ($providers as $key => $provider)
                <div class="panel">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-5 py-4">
                        <div class="flex items-center gap-3">
                            <h2 class="font-semibold text-slate-900">{{ $names[$key] }}</h2>
                            @if ($provider['enabled'])
                                <span class="chip border-emerald-200 bg-emerald-50 text-emerald-700">{{ __('ui.oauth_status_on') }}</span>
                            @elseif ($provider['configured'])
                                <span class="chip">{{ __('ui.oauth_status_off') }}</span>
                            @else
                                <span class="chip chip-peach">{{ __('ui.oauth_status_setup') }}</span>
                            @endif
                        </div>
                        <select name="{{ $key }}_enabled" class="field w-auto" aria-label="{{ $names[$key] }}">
                            <option value="1" @selected(old($key.'_enabled', $provider['enabled'] ? '1' : '0') === '1')>{{ __('ui.oauth_enabled') }}</option>
                            <option value="0" @selected(old($key.'_enabled', $provider['enabled'] ? '1' : '0') === '0')>{{ __('ui.oauth_disabled') }}</option>
                        </select>
                    </div>

                    <div class="space-y-4 p-5">
                        <div>
                            <span class="label">{{ __('ui.oauth_redirect_uri') }}</span>
                            <div class="mt-1.5 flex gap-2">
                                <input type="text" readonly value="{{ $provider['redirect_uri'] }}" id="uri-{{ $key }}" class="field font-mono text-xs" onfocus="this.select()">
                                <button type="button" class="btn-small h-9" onclick="navigator.clipboard.writeText(document.getElementById('uri-{{ $key }}').value)">{{ __('ui.oauth_copy') }}</button>
                            </div>
                            <p class="mt-1.5 text-xs text-slate-500">
                                {{ __('ui.oauth_redirect_help', ['provider' => $names[$key]]) }}
                                <a href="{{ $docs[$key] }}" target="_blank" rel="noopener noreferrer" class="underline underline-offset-4 hover:text-slate-900">{{ $names[$key] }} ↗</a>
                            </p>
                        </div>

                        @foreach ($provider['fields'] as $field => $meta)
                            <div>
                                <label class="label" for="{{ $key }}_{{ $field }}">{{ $labels[$field] }}</label>
                                @if ($field === 'private_key')
                                    <textarea id="{{ $key }}_{{ $field }}" name="{{ $key }}_{{ $field }}" rows="4" autocomplete="off" spellcheck="false" placeholder="{{ $meta['set'] ? __('ui.oauth_secret_saved') : '-----BEGIN PRIVATE KEY-----' }}" class="field mt-1.5 font-mono text-xs"></textarea>
                                @elseif ($meta['secret'])
                                    <input id="{{ $key }}_{{ $field }}" type="password" name="{{ $key }}_{{ $field }}" autocomplete="new-password" placeholder="{{ $meta['set'] ? __('ui.oauth_secret_saved') : '' }}" class="field mt-1.5">
                                @else
                                    <input id="{{ $key }}_{{ $field }}" type="text" name="{{ $key }}_{{ $field }}" value="{{ old($key.'_'.$field, $meta['value']) }}" autocomplete="off" class="field mt-1.5 font-mono text-xs">
                                @endif
                                @if ($meta['secret'] && $meta['set'])
                                    <p class="mt-1.5 text-xs text-slate-500">{{ __('ui.oauth_secret_keep') }}</p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach

            <div class="flex justify-end"><button class="btn-primary">{{ __('ui.admin_save') }}</button></div>
        </form>
    </section>
@endsection
