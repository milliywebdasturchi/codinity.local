@extends('layouts.app')

@section('title', __('ui.manage_interview'))

@section('content')
    <section class="container-page py-8">
        <header class="page-head flex flex-wrap items-end justify-between gap-4"><div><h1 class="sr-only">{{ __('ui.manage_interview') }}</h1><p>{{ __('ui.manage_interview_intro') }}</p></div>
            <a href="{{ route('interview-management.create') }}" class="btn-primary">+ {{ __('ui.create_interview_question') }}</a>
        </header>
        <div class="mt-6 space-y-3">
            @forelse ($questions as $question)
                <article class="flex flex-wrap items-center justify-between gap-4 card">
                    <div class="max-w-3xl">
                        <h2 class="font-semibold text-slate-900">{{ $question->question }}</h2>
                        <p class="mt-1 text-xs text-slate-500">{{ $question->category->localizedName() }} · {{ __('ui.content_status_'.$question->status) }}</p>
                    </div>
                    <a href="{{ route('interview-management.edit', $question) }}" class="btn-small">{{ __('ui.edit_content') }}</a>
                </article>
            @empty
                <div class="empty-state text-slate-500">{{ __('ui.no_managed_interview') }}</div>
            @endforelse
        </div>
        <div class="mt-6">{{ $questions->links() }}</div>
    </section>
@endsection
