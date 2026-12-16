@extends('layouts.app')

@section('title', __('ui.admin_reports'))

@section('content')
    <section class="page">
        @include('admin.partials.heading', ['title' => __('ui.admin_reports')])
        <div class="panel mt-4 max-w-4xl">
            <form method="GET" action="{{ route('admin.reports') }}" class="flex flex-wrap gap-3 p-4">
                <input type="date" name="from" value="{{ $from }}" aria-label="{{ __('ui.report_from') }}" class="field sm:w-44">
                <input type="date" name="to" value="{{ $to }}" aria-label="{{ __('ui.report_to') }}" class="field sm:w-44">
                <button class="btn-primary">{{ __('ui.apply_filters') }}</button>
                <a href="{{ route('admin.reports', ['from' => $from, 'to' => $to, 'export' => 'csv']) }}" class="btn-secondary sm:ml-auto">CSV</a>
            </form>
            <table class="data-table border-t border-slate-200">
                <tbody>
                    @foreach ($rows as $key => $count)
                        <tr>
                            <td>{{ __('ui.report_'.$key) }}</td>
                            <td class="text-right font-semibold text-slate-900">{{ $count }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endsection
