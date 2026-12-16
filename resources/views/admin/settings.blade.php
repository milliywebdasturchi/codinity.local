@extends('layouts.app')

@section('title', __('ui.admin_settings'))

@section('content')
    <section class="page">
        @include('admin.partials.heading', ['title' => __('ui.admin_settings')])
        <form method="POST" action="{{ route('admin.settings.update') }}" class="panel mt-4 max-w-3xl">
            @csrf
            @method('PUT')
            <h2 class="panel-head">{{ __('ui.admin_settings') }}</h2>
            <div class="space-y-4 p-5">
                @include('auth.partials.form-errors')
                <label class="block text-sm font-medium text-slate-700">{{ __('ui.setting_contact_email') }}
                    <input type="email" name="contact_email" value="{{ old('contact_email', $values['contact_email'] ?? config('codinity.contact_email')) }}" class="field mt-2">
                </label>
                @foreach (['announcement_uz', 'announcement_ru'] as $field)
                    <label class="block text-sm font-medium text-slate-700">{{ __('ui.setting_'.$field) }}
                        <textarea name="{{ $field }}" rows="2" maxlength="500" class="field mt-2">{{ old($field, $values[$field] ?? '') }}</textarea>
                    </label>
                @endforeach
                @foreach (['registration_enabled' => '1', 'auto_publish_challenges' => '0'] as $field => $default)
                    <label class="block text-sm font-medium text-slate-700">{{ __('ui.setting_'.$field) }}
                        <select name="{{ $field }}" class="field mt-2">
                            <option value="1" @selected(($values[$field] ?? $default) === '1')>{{ __('ui.yes_option') }}</option>
                            <option value="0" @selected(($values[$field] ?? $default) === '0')>{{ __('ui.no_option') }}</option>
                        </select>
                    </label>
                @endforeach
            </div>
            <div class="panel-foot"><button class="btn-primary">{{ __('ui.admin_save') }}</button></div>
        </form>
    </section>
@endsection
