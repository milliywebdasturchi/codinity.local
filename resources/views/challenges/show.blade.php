@extends('layouts.app')

@section('title', $challenge->title)
@section('bare', '1')
@section('workspace', '1')

@php
    $user = auth()->user();
    $canRun = $user !== null && $user->hasVerifiedEmail();
    $icon = fn (string $path, string $class = 'h-4 w-4') => '<svg class="'.$class.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$path.'</svg>';
    $spinner = fn (string $class = 'h-4 w-4') => '<svg class="'.$class.' animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="3" opacity=".25"/><path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>';
    $icons = [
        'list' => '<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>',
        'left' => '<path d="m15 18-6-6 6-6"/>',
        'right' => '<path d="m9 18 6-6-6-6"/>',
        'shuffle' => '<path d="M16 3h5v5M4 20 21 3M21 16v5h-5M15 15l6 6M4 4l5 5"/>',
        'play' => '<polygon points="6 3 20 12 6 21 6 3"/>',
        'upload' => '<path d="M12 13v8"/><path d="m8 17 4-4 4 4"/><path d="M20 17.6A5 5 0 0 0 18 8h-1.26A8 8 0 1 0 4 16.3"/>',
        'bell' => '<path d="M6 8a6 6 0 1 1 12 0c0 7 3 8 3 8H3s3-1 3-8M10 20a2 2 0 0 0 4 0"/>',
        'code' => '<path d="m16 18 6-6-6-6M8 6l-6 6 6 6"/>',
        'reset' => '<path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/>',
        'check' => '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><path d="m22 4-10 10.01-3-3"/>',
        'back' => '<path d="m12 19-7-7 7-7M19 12H5"/>',
    ];
    $difficultyChip = ['beginner' => 'chip-success', 'junior' => 'chip-peach', 'middle' => 'chip-danger', 'senior' => 'chip-danger', 'expert' => 'chip-danger'];
    $statusChip = fn (string $status) => match ($status) {
        'accepted' => 'chip-success',
        'review' => '',
        'pending' => 'chip-peach',
        default => 'chip-danger',
    };
    $unread = $user?->unreadNotifications()->count() ?? 0;
    $xp = (int) config('codinity.xp.challenge');

    $submissionData = $submissions->map(fn ($submission) => [
        'id' => $submission->id,
        'version' => $submission->version,
        'language' => $submission->language,
        'language_label' => config('codinity.languages.'.$submission->language.'.label', $submission->language),
        'status' => $submission->status,
        'status_label' => __('ui.submission_status_'.$submission->status),
        'passed' => $submission->passed_tests,
        'total' => $submission->total_tests,
        'runtime_ms' => $submission->runtime_ms,
        'memory_kb' => $submission->memory_kb,
        'date' => $submission->submitted_at?->format('d.m.Y H:i'),
        'code' => $submission->code,
    ])->values();

    $stringKeys = [
        'ws_run', 'ws_submit', 'ws_saved', 'ws_saving', 'ws_cursor', 'ws_case', 'ws_custom_input', 'ws_no_samples', 'ws_no_result',
        'ws_running', 'ws_status_ok', 'ws_runtime', 'ws_memory', 'ws_stdout', 'ws_stderr', 'ws_compile_output', 'ws_hidden_test_failed',
        'ws_xp_awarded', 'ws_accepted', 'ws_not_configured', 'ws_network_error', 'ws_rate_limited', 'ws_session_expired', 'ws_empty_submissions',
        'ws_load_into_editor', 'ws_back', 'ws_read_only', 'ws_loaded', 'ws_input', 'ws_expected', 'ws_actual', 'ws_reset_confirm', 'ws_solved',
        'ws_not_solved', 'ws_hidden_case', 'ws_run_passed', 'ws_run_passed_solved', 'ws_custom_input_placeholder', 'ws_xp', 'submission_status_accepted', 'submission_status_wrong_answer', 'submission_status_runtime_error',
        'submission_status_compile_error', 'submission_status_time_limit', 'submission_status_review', 'submission_status_pending', 'submission_tests_passed', 'submission_version',
    ];
    $config = [
        'challengeId' => $challenge->id,
        'urls' => [
            'run' => route('challenges.run', $challenge),
            'submit' => route('challenges.submit', $challenge),
        ],
        'authed' => $canRun,
        'xp' => $xp,
        'solved' => $solved,
        'languages' => $languages->map(fn ($language) => ['label' => $language['label'], 'starter' => (string) $language['starter_code']])->all(),
        'samples' => $sampleTests->map(fn ($test) => ['input' => $test->input, 'expected' => $test->expected_output])->values()->all(),
        'submissions' => $submissionData->all(),
        'languageLabels' => collect(config('codinity.languages'))->map(fn ($language) => $language['label'])->all(),
        'strings' => collect($stringKeys)->mapWithKeys(fn ($key) => [$key => __('ui.'.$key)])->all(),
    ];
@endphp

@section('content')
<div id="ws" class="ws flex h-full flex-col bg-stone-100" data-mtab="desc">
    {{-- Top bar --}}
    <header class="flex h-12 shrink-0 items-center gap-1 border-b border-stone-200 bg-white px-2 sm:px-3">
        <div class="flex items-center gap-0.5 sm:gap-1">
            <a href="{{ route('home') }}" class="mr-1 flex h-8 w-8 shrink-0 items-center justify-center rounded-md border border-stone-200 bg-white font-mono text-xs font-semibold text-stone-950 shadow-sm" aria-label="Codinity">&lt;/&gt;</a>
            <a href="{{ route('challenges.index') }}" class="nav-link flex items-center gap-2 !px-2 sm:!px-3" title="{{ __('ui.ws_problem_list') }}">
                {!! $icon($icons['list']) !!}<span class="hidden md:inline">{{ __('ui.ws_problem_list') }}</span>
            </a>
            @foreach ([[$previousUrl, 'left', 'ui.ws_previous'], [$nextUrl, 'right', 'ui.ws_next']] as [$url, $glyph, $label])
                @if ($url)
                    <a href="{{ $url }}" class="nav-link !px-1.5" title="{{ __($label) }}" aria-label="{{ __($label) }}">{!! $icon($icons[$glyph]) !!}</a>
                @else
                    <span class="rounded-md px-1.5 py-2 text-stone-300" aria-hidden="true">{!! $icon($icons[$glyph]) !!}</span>
                @endif
            @endforeach
            <a href="{{ route('challenges.random', ['from' => $challenge->slug]) }}" class="nav-link hidden !px-1.5 sm:block" title="{{ __('ui.ws_random') }}" aria-label="{{ __('ui.ws_random') }}">{!! $icon($icons['shuffle']) !!}</a>
        </div>

        <div class="flex flex-1 items-center justify-center gap-1.5 sm:gap-2">
            @if ($canRun && $languages->isNotEmpty())
                <button type="button" id="ws-run" class="btn-secondary !h-8 !px-2.5 sm:!px-3" title="{{ __('ui.ws_run') }} (Ctrl+Enter)">
                    <span data-icon>{!! $icon($icons['play']) !!}</span><span data-spinner class="hidden">{!! $spinner() !!}</span>
                    <span class="hidden sm:inline">{{ __('ui.ws_run') }}</span>
                </button>
                <button type="button" id="ws-submit" class="btn-primary !h-8 !px-2.5 sm:!px-3" title="{{ __('ui.ws_submit') }} (Ctrl+Shift+Enter)">
                    <span data-icon>{!! $icon($icons['upload']) !!}</span><span data-spinner class="hidden">{!! $spinner() !!}</span>
                    <span class="hidden sm:inline">{{ __('ui.ws_submit') }}</span>
                </button>
            @elseif ($user === null)
                <a href="{{ route('challenges.sign-in', $challenge) }}" class="btn-primary !h-8">{{ __('ui.login') }}</a>
            @elseif (! $user->hasVerifiedEmail())
                <a href="{{ route('verification.notice') }}" class="btn-secondary !h-8 !px-3 text-xs sm:text-sm">{{ __('ui.verify_email') }}</a>
            @endif
        </div>

        <div class="flex items-center gap-1">
            @auth
                <a href="{{ route('notifications.index') }}" class="nav-link relative !px-2" aria-label="{{ __('ui.notifications_title') }}" title="{{ __('ui.notifications_title') }}">
                    {!! $icon($icons['bell'], 'h-5 w-5') !!}
                    @if ($unread > 0)
                        <span class="absolute right-0 top-0 rounded-full bg-stone-950 px-1.5 text-[10px] font-bold text-white">{{ $unread }}</span>
                    @endif
                </a>
                @include('layouts.partials.user-menu')
            @endauth
        </div>
    </header>

    {{-- Phone: one section at a time --}}
    <nav class="flex h-10 shrink-0 items-center gap-1 border-b border-stone-200 bg-white px-2 lg:hidden" aria-label="{{ $challenge->title }}">
        @foreach (['desc' => 'ws_tab_description', 'code' => 'ws_tab_code', 'result' => 'ws_tab_result'] as $key => $label)
            <button type="button" class="ws-tab flex-1" data-mtab-btn="{{ $key }}" aria-selected="{{ $key === 'desc' ? 'true' : 'false' }}">{{ __('ui.'.$label) }}</button>
        @endforeach
    </nav>

    <div id="ws-body" class="flex min-h-0 flex-1 flex-col gap-2 p-2 lg:flex-row lg:gap-0">
        {{-- Left: description / my solutions --}}
        <section class="ws-pane ws-left">
            <div class="flex h-10 shrink-0 items-center gap-1 border-b border-stone-200 bg-stone-50 px-2" role="tablist">
                <button type="button" class="ws-tab" role="tab" data-ltab-btn="desc" aria-selected="true">{{ __('ui.ws_tab_description') }}</button>
                <button type="button" class="ws-tab" role="tab" data-ltab-btn="subs" aria-selected="false">{{ __('ui.ws_tab_submissions') }}</button>
            </div>

            <div class="min-h-0 flex-1 overflow-y-auto" data-ltab="desc">
                <article class="p-5">
                    <h1 class="text-xl font-semibold tracking-tight text-stone-950">{{ $number }}. {{ $challenge->title }}</h1>
                    <div class="mt-3 flex flex-wrap items-center gap-1.5">
                        <span class="chip {{ $difficultyChip[$challenge->difficulty] ?? '' }}">{{ __('ui.level_'.$challenge->difficulty) }}</span>
                        <span class="chip">{{ $challenge->category->localizedName() }}</span>
                        @foreach ($challenge->technologies as $technology)
                            <span class="tag font-mono">{{ $technology->name }}</span>
                        @endforeach
                        @if ($challenge->is_premium)
                            <span class="chip chip-peach font-mono">{{ __('ui.premium') }}</span>
                        @endif
                    </div>

                    <div class="prose-text mt-5">{{ $challenge->instructions }}</div>

                    @foreach ($sampleTests as $test)
                        <section class="mt-6">
                            <h2 class="text-sm font-semibold text-stone-950">{{ __('ui.ws_example', ['number' => $loop->iteration]) }}</h2>
                            <div class="mt-2 space-y-2 rounded-lg border border-stone-200 bg-stone-50 p-3">
                                <div>
                                    <p class="font-mono text-[11px] uppercase tracking-wider text-stone-500">{{ __('ui.ws_input') }}</p>
                                    <pre class="mt-1 whitespace-pre-wrap break-words font-mono text-[13px] leading-6 text-stone-900">{{ $test->input }}</pre>
                                </div>
                                <div>
                                    <p class="font-mono text-[11px] uppercase tracking-wider text-stone-500">{{ __('ui.ws_output') }}</p>
                                    <pre class="mt-1 whitespace-pre-wrap break-words font-mono text-[13px] leading-6 text-stone-900">{{ $test->expected_output }}</pre>
                                </div>
                            </div>
                        </section>
                    @endforeach

                    <section class="mt-6">
                        <h2 class="text-sm font-semibold text-stone-950">{{ __('ui.ws_constraints') }}</h2>
                        <ul class="mt-2 list-disc space-y-1 pl-5 font-mono text-[13px] text-stone-700">
                            <li>{{ __('ui.ws_time_limit', ['value' => $challenge->time_limit_ms]) }}</li>
                            <li>{{ __('ui.ws_memory_limit', ['value' => (int) round($challenge->memory_limit_kb / 1000)]) }}</li>
                        </ul>
                    </section>
                </article>
            </div>

            <div class="hidden min-h-0 flex-1 flex-col overflow-hidden" data-ltab="subs" data-display="flex">
                <div id="ws-sub-list" class="min-h-0 flex-1 overflow-y-auto">
                    <p id="ws-sub-empty" @class(['p-5 text-sm text-stone-500', 'hidden' => $submissions->isNotEmpty()])>{{ __('ui.ws_empty_submissions') }}</p>
                    <ul id="ws-sub-items" class="divide-y divide-stone-200">
                        @foreach ($submissions as $submission)
                            <li data-sub-item="{{ $submission->id }}">
                                <button type="button" class="flex w-full flex-wrap items-center gap-x-3 gap-y-1 px-4 py-3 text-left transition hover:bg-stone-50" data-sub-open="{{ $submission->id }}">
                                    <span class="chip {{ $statusChip($submission->status) }}">{{ __('ui.submission_status_'.$submission->status) }}</span>
                                    <span class="font-mono text-xs text-stone-700">{{ config('codinity.languages.'.$submission->language.'.label', $submission->language) }}</span>
                                    @if ($submission->runtime_ms !== null)
                                        <span class="font-mono text-xs text-stone-500">{{ $submission->runtime_ms }} ms</span>
                                    @endif
                                    @if ($submission->memory_kb !== null)
                                        <span class="font-mono text-xs text-stone-500">{{ $submission->memory_kb >= 1024 ? number_format($submission->memory_kb / 1024, 1).' MB' : $submission->memory_kb.' KB' }}</span>
                                    @endif
                                    <time class="ml-auto font-mono text-xs text-stone-500">{{ $submission->submitted_at?->format('d.m.Y H:i') }}</time>
                                </button>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <div id="ws-sub-detail" class="hidden min-h-0 flex-1 flex-col" data-display="flex">
                    <div class="flex shrink-0 flex-wrap items-center gap-2 border-b border-stone-200 px-3 py-2">
                        <button type="button" class="btn-small" id="ws-sub-back">{!! $icon($icons['back'], 'h-3.5 w-3.5') !!}{{ __('ui.ws_back') }}</button>
                        <span id="ws-sub-title" class="text-xs font-semibold text-stone-900"></span>
                        <span id="ws-sub-meta" class="font-mono text-xs text-stone-500"></span>
                        <button type="button" class="btn-primary !h-8 ml-auto !px-3 text-xs" id="ws-sub-load">{{ __('ui.ws_load_into_editor') }}</button>
                    </div>
                    <p class="shrink-0 px-4 pt-2 font-mono text-[11px] uppercase tracking-wider text-stone-500">{{ __('ui.ws_read_only') }}</p>
                    <div id="ws-sub-code" class="min-h-0 flex-1 overflow-hidden"></div>
                </div>
            </div>

            <footer class="flex h-10 shrink-0 items-center justify-between gap-3 border-t border-stone-200 bg-stone-50 px-4 text-xs">
                <span id="ws-solved" class="{{ $solved ? 'flex' : 'hidden' }} items-center gap-1.5 font-medium text-emerald-700">
                    {!! $icon($icons['check'], 'h-4 w-4') !!}{{ __('ui.ws_solved') }}
                </span>
                <span id="ws-unsolved" class="{{ $solved ? 'hidden' : 'block' }} text-stone-500">{{ __('ui.ws_not_solved') }}</span>
                <span class="font-mono font-semibold text-amber-700">{{ __('ui.ws_xp', ['xp' => $xp]) }}</span>
            </footer>
        </section>

        <div class="ws-vsplit hidden lg:flex" id="ws-vsplit" role="separator" aria-orientation="vertical" tabindex="0" aria-label="{{ __('ui.ws_resize_width') }}"><span></span></div>

        {{-- Right: code on top, tests / result below --}}
        <div class="ws-right flex min-h-0 min-w-0 flex-1 flex-col gap-2 lg:gap-0">
            <section class="ws-pane ws-code">
                <div class="flex h-10 shrink-0 items-center gap-2 border-b border-stone-200 bg-stone-50 px-3">
                    <span class="flex items-center gap-1.5 text-sm font-medium text-stone-950">{!! $icon($icons['code'], 'h-4 w-4 text-stone-500') !!}{{ __('ui.ws_tab_code') }}</span>
                    @if ($languages->isNotEmpty())
                        <select id="ws-language" class="field !h-7 !w-auto !py-0 text-xs" aria-label="{{ __('ui.submission_language') }}">
                            @foreach ($languages as $language)
                                <option value="{{ $language['key'] }}">{{ $language['label'] }}</option>
                            @endforeach
                        </select>
                        <button type="button" id="ws-reset" class="btn-small ml-auto" title="{{ __('ui.ws_reset_template') }}">
                            {!! $icon($icons['reset'], 'h-3.5 w-3.5') !!}<span class="hidden sm:inline">{{ __('ui.ws_reset_template') }}</span>
                        </button>
                    @endif
                </div>
                @if ($languages->isNotEmpty())
                    <div id="ws-editor" class="min-h-0 flex-1 overflow-hidden"></div>
                    <div class="flex h-7 shrink-0 items-center justify-between border-t border-stone-200 bg-stone-50 px-3 font-mono text-xs text-stone-500">
                        <span id="ws-save-state">{{ __('ui.ws_saved') }}</span>
                        <span id="ws-cursor">{{ __('ui.ws_cursor', ['line' => 1, 'column' => 1]) }}</span>
                    </div>
                @else
                    <p class="p-5 text-sm text-stone-500">{{ __('ui.ws_no_languages') }}</p>
                @endif
            </section>

            <div class="ws-hsplit hidden lg:flex" id="ws-hsplit" role="separator" aria-orientation="horizontal" tabindex="0" aria-label="{{ __('ui.ws_resize_height') }}"><span></span></div>

            <section class="ws-pane ws-bottom">
                <div class="flex h-10 shrink-0 items-center gap-1 border-b border-stone-200 bg-stone-50 px-2" role="tablist">
                    <button type="button" class="ws-tab" role="tab" data-btab-btn="tests" aria-selected="true">{{ __('ui.ws_tab_tests') }}</button>
                    <button type="button" class="ws-tab" role="tab" data-btab-btn="result" aria-selected="false">{{ __('ui.ws_tab_result') }}</button>
                </div>

                <div class="min-h-0 flex-1 overflow-y-auto p-4" data-btab="tests">
                    <div id="ws-cases" class="flex flex-wrap gap-1.5"></div>
                    <div id="ws-case-view" class="mt-3 space-y-3"></div>
                    <textarea id="ws-custom-input" rows="4" spellcheck="false" class="form-input mt-3 hidden font-mono text-[13px]" placeholder="{{ __('ui.ws_custom_input_placeholder') }}" aria-label="{{ __('ui.ws_custom_input') }}"></textarea>
                </div>

                <div class="hidden min-h-0 flex-1 overflow-y-auto p-4" data-btab="result" aria-live="polite">
                    <div id="ws-result">
                        @if ($user === null)
                            <p class="text-sm text-stone-500">{{ __('ui.ws_login_hint') }}</p>
                        @else
                            <p class="text-sm text-stone-500">{{ __('ui.ws_no_result') }}</p>
                        @endif
                    </div>
                </div>
            </section>
        </div>
    </div>

    <script type="application/json" id="ws-config">{!! json_encode($config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
</div>
@endsection

@push('scripts')
    @vite('resources/js/challenge-workspace.js')
@endpush
