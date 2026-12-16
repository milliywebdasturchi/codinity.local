@extends('layouts.app')

@section('title', __('ui.plans_title'))

@section('content')
    <section class="page">
        @include('admin.partials.heading', ['title' => __('ui.plans_title')])
        <div class="mt-4">@include('auth.partials.form-errors')</div>

        <div class="mt-4 grid items-start gap-4 xl:grid-cols-2">
            @foreach ($plans as $plan)
                <form method="POST" action="{{ route('admin.plans.update', $plan) }}" class="panel">
                    @csrf
                    @method('PUT')
                    <h2 class="panel-head">{{ $plan->slug }}</h2>
                    <div class="grid gap-4 p-5 md:grid-cols-2">
                        @include('admin.partials.plan-fields', ['plan' => $plan])
                    </div>
                    <div class="panel-foot"><button class="btn-primary">{{ __('ui.admin_save') }}</button></div>
                </form>
            @endforeach

            <form method="POST" action="{{ route('admin.plans.store') }}" class="panel">
                @csrf
                <h2 class="panel-head">{{ __('ui.plan_new') }}</h2>
                <div class="grid gap-4 p-5 md:grid-cols-2">
                    <label class="block text-sm text-slate-700 md:col-span-2">slug
                        <input name="slug" required maxlength="100" class="field mt-2">
                    </label>
                    @include('admin.partials.plan-fields', ['plan' => new \App\Models\Plan])
                </div>
                <div class="panel-foot"><button class="btn-primary">{{ __('ui.admin_add') }}</button></div>
            </form>
        </div>
    </section>
@endsection
