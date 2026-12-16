@extends('layouts.app')

@section('title', __('ui.manage_academy'))

@section('content')
    <section class="container-page py-8">
        <header class="page-head flex flex-wrap items-end justify-between gap-4"><div><h1 class="sr-only">{{ __('ui.manage_academy') }}</h1><p>{{ __('ui.manage_learning_intro') }}</p></div>
            <a href="{{ route('academy-management.create') }}" class="btn-primary">+ {{ __('ui.create_learning_material') }}</a>
        </header>
        <div class="mt-6 space-y-3">
            @forelse ($materials as $material)
                <article class="flex flex-wrap items-center justify-between gap-4 card">
                    <div>
                        <h2 class="font-semibold text-slate-900">{{ $material->title }}</h2>
                        <p class="mt-1 text-xs text-slate-500">{{ $material->category->localizedName() }} · {{ __('ui.content_status_'.$material->status) }}</p>
                    </div>
                    <a href="{{ route('academy-management.edit', $material) }}" class="btn-small">{{ __('ui.edit_content') }}</a>
                </article>
            @empty
                <div class="empty-state text-slate-500">{{ __('ui.no_managed_learning') }}</div>
            @endforelse
        </div>
        <div class="mt-6">{{ $materials->links() }}</div>
    </section>
@endsection
