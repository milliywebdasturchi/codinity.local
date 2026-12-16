@extends('layouts.app')

@section('title', __('ui.admin_audit'))

@section('content')
    <section class="page">
        @include('admin.partials.heading', ['title' => __('ui.admin_audit')])
        <div class="panel mt-4">
            <div class="relative overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>{{ __('ui.admin_name') }}</th>
                            <th>{{ __('ui.admin_action') }}</th>
                            <th>{{ __('ui.admin_object') }}</th>
                            <th>{{ __('ui.admin_date') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($logs as $log)
                            <tr>
                                <td class="font-semibold text-slate-800">{{ $log->user?->username ?: $log->user?->name ?: '—' }}</td>
                                <td><span class="badge">{{ $log->action }}</span></td>
                                <td>{{ $log->subject_type ? class_basename($log->subject_type).' #'.$log->subject_id : '—' }}</td>
                                <td class="whitespace-nowrap">{{ $log->created_at->format('d.m.Y H:i') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4">{{ __('ui.admin_empty') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($logs->hasPages())
                <div class="border-t border-slate-200 p-4">{{ $logs->links() }}</div>
            @endif
        </div>
    </section>
@endsection
