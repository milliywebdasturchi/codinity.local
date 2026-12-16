@extends('layouts.app')

@section('title', __('pages.'.$page.'.title'))

@section('content')
    <section class="container-page py-8">
        <x-page-hero tone="plain" :title="__('pages.'.$page.'.title')" />
        <div class="mx-auto max-w-3xl">

        @if (in_array($page, ['terms', 'privacy'], true))
            <p class="mt-6 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">{{ __('pages.draft_notice') }}</p>
        @endif

        <div class="card mt-6 space-y-8 sm:p-9">
            @foreach (__('pages.'.$page.'.sections') as [$heading, $text])
                <section>
                    <h2 class="section-title">{{ $heading }}</h2>
                    <p class="mt-3 text-sm leading-7 text-slate-700">{{ $text }}</p>
                </section>
            @endforeach
        </div>

        @if ($page === 'contact')
            @php($contactEmail = \App\Models\Setting::read('contact_email', config('codinity.contact_email')))
            @if ($contactEmail)
                <a href="mailto:{{ $contactEmail }}" class="btn-primary mt-6">{{ $contactEmail }}</a>
            @else
                <a href="{{ route('forum.index') }}" class="btn-primary mt-6">{{ __('ui.forum_title') }}</a>
            @endif
        @endif
        </div>
    </section>
@endsection
