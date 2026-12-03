@extends('layouts.app')

@section('title', __('ui.manage_interview'))

@section('content')
    <section class="mx-auto max-w-6xl px-5 py-12 lg:px-8">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-3xl font-extrabold text-white">{{ __('ui.manage_interview') }}</h1>
                <p class="mt-2 text-sm text-slate-400">{{ __('ui.manage_interview_intro') }}</p>
            </div>
            <a href="{{ route('interview-management.create') }}" class="rounded-xl bg-codinity-blue px-5 py-3 text-sm font-bold text-white">{{ __('ui.create_interview_question') }}</a>
        </div>
        <div class="mt-6 space-y-3">
            @forelse ($questions as $question)
                <article class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-white/10 bg-slate-900/70 p-5">
                    <div class="max-w-3xl">
                        <h2 class="font-bold text-white">{{ $question->question }}</h2>
                        <p class="mt-1 text-xs text-slate-500">{{ $question->category->localizedName() }} · {{ __('ui.content_status_'.$question->status) }}</p>
                    </div>
                    <a href="{{ route('interview-management.edit', $question) }}" class="rounded-lg border border-white/10 px-4 py-2 text-sm font-semibold text-slate-200">{{ __('ui.edit_content') }}</a>
                </article>
            @empty
                <div class="rounded-2xl border border-dashed border-white/15 bg-slate-900/40 px-6 py-12 text-center text-slate-400">{{ __('ui.no_managed_interview') }}</div>
            @endforelse
        </div>
        <div class="mt-6">{{ $questions->links() }}</div>
    </section>
@endsection
