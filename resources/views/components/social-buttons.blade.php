{{-- Google / Apple / GitHub sign-in. A provider the administrator has not enabled yet is shown disabled. --}}
@php
    $providers = [
        'google' => [
            'label' => 'Google',
            'icon' => '<svg class="h-4 w-4" viewBox="0 0 24 24" aria-hidden="true"><path fill="#4285F4" d="M23.5 12.27c0-.85-.08-1.67-.22-2.45H12v4.63h6.45a5.52 5.52 0 0 1-2.39 3.62v3h3.87c2.27-2.09 3.57-5.17 3.57-8.8Z"/><path fill="#34A853" d="M12 24c3.24 0 5.95-1.07 7.93-2.91l-3.87-3a7.2 7.2 0 0 1-10.7-3.78H1.32v3.09A12 12 0 0 0 12 24Z"/><path fill="#FBBC05" d="M5.36 14.31a7.2 7.2 0 0 1 0-4.62V6.6H1.32a12 12 0 0 0 0 10.8l4.04-3.09Z"/><path fill="#EA4335" d="M12 4.75c1.76 0 3.34.61 4.59 1.8l3.43-3.43A11.5 11.5 0 0 0 12 0 12 12 0 0 0 1.32 6.6l4.04 3.09A7.2 7.2 0 0 1 12 4.75Z"/></svg>',
        ],
        'apple' => [
            'label' => 'Apple',
            'icon' => '<svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M16.37 1.43c0 1.14-.42 2.2-1.25 3.17-.99 1.14-2.18 1.8-3.48 1.7a3.6 3.6 0 0 1-.03-.43c0-1.1.48-2.27 1.33-3.23.43-.49.97-.9 1.62-1.22.65-.32 1.26-.49 1.84-.52.01.18.02.35.02.53ZM20.9 17.2c-.35.8-.77 1.55-1.26 2.23-.67.93-1.22 1.57-1.64 1.93-.65.6-1.35.91-2.1.93-.54 0-1.19-.15-1.95-.46-.76-.3-1.46-.45-2.1-.45-.67 0-1.39.15-2.16.45-.77.31-1.4.47-1.87.49-.72.03-1.44-.29-2.15-.95-.46-.39-1.03-1.06-1.72-2.02-.74-1.02-1.35-2.2-1.82-3.55-.5-1.46-.76-2.87-.76-4.24 0-1.57.34-2.92 1.02-4.05a5.96 5.96 0 0 1 2.14-2.15 5.77 5.77 0 0 1 2.9-.81c.57 0 1.32.18 2.25.52.93.35 1.52.52 1.78.52.2 0 .85-.2 1.95-.61 1.04-.37 1.92-.52 2.64-.46 1.95.16 3.42.93 4.39 2.32-1.75 1.06-2.61 2.54-2.59 4.45.02 1.48.56 2.71 1.6 3.69.47.45 1 .8 1.58 1.04-.13.37-.26.73-.4 1.07Z"/></svg>',
        ],
        'github' => [
            'label' => 'GitHub',
            'icon' => '<svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 .5A11.5 11.5 0 0 0 .5 12c0 5.08 3.29 9.39 7.86 10.91.58.1.79-.25.79-.56v-2c-3.2.7-3.87-1.37-3.87-1.37-.52-1.33-1.28-1.69-1.28-1.69-1.04-.71.08-.7.08-.7 1.15.08 1.76 1.19 1.76 1.19 1.03 1.76 2.69 1.25 3.35.96.1-.74.4-1.25.73-1.54-2.55-.29-5.24-1.28-5.24-5.69 0-1.26.45-2.28 1.18-3.09-.12-.29-.51-1.46.11-3.05 0 0 .97-.31 3.17 1.18a11 11 0 0 1 5.78 0c2.2-1.49 3.17-1.18 3.17-1.18.63 1.59.23 2.76.11 3.05.74.81 1.18 1.83 1.18 3.09 0 4.42-2.69 5.39-5.25 5.68.41.36.78 1.06.78 2.13v3.16c0 .31.21.67.8.56A11.5 11.5 0 0 0 23.5 12 11.5 11.5 0 0 0 12 .5Z"/></svg>',
        ],
    ];
@endphp

<div class="mt-6">
    <div class="flex items-center gap-3 text-xs text-slate-500">
        <span class="h-px flex-1 bg-slate-200"></span>
        {{ __('ui.oauth_or_continue') }}
        <span class="h-px flex-1 bg-slate-200"></span>
    </div>
    <div class="mt-4 grid grid-cols-3 gap-2">
        @foreach ($providers as $key => $provider)
            @if (\App\Services\OAuthService::isEnabled($key))
                <a href="{{ route('oauth.redirect', $key) }}" class="btn-secondary px-2" aria-label="{{ $provider['label'] }}">
                    {!! $provider['icon'] !!}
                    <span class="hidden min-[400px]:inline">{{ $provider['label'] }}</span>
                </a>
            @else
                <button type="button" disabled class="btn-secondary cursor-not-allowed px-2 opacity-50" title="{{ __('ui.oauth_unavailable') }}" aria-label="{{ $provider['label'] }}">
                    {!! $provider['icon'] !!}
                    <span class="hidden min-[400px]:inline">{{ $provider['label'] }}</span>
                </button>
            @endif
        @endforeach
    </div>
</div>
