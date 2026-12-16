{{-- Avatar, password and e-mail panels: each is its own form. --}}
<x-settings-panel name="avatar" :title="__('ui.avatar')" :description="__('ui.settings_avatar_desc')" :heading="__('ui.avatar')" :card-description="__('ui.avatar_help')"
    :action="route('profile.avatar.update')" enctype="multipart/form-data" :save="__('ui.avatar_upload')" :has-error="$hasError(['avatar'])">
    <x-settings-row :label="__('ui.avatar')">
        <div class="flex items-center gap-4">
            @if ($user->profile?->avatar_path)
                {{-- The version query makes the browser fetch the new picture after an upload. --}}
                <img src="{{ route('profiles.avatar', $user->username) }}?v={{ md5($user->profile->avatar_path) }}" alt="{{ __('ui.avatar') }}" class="h-20 w-20 shrink-0 rounded-xl border border-slate-200 object-cover">
            @else
                <div class="flex h-20 w-20 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-2xl font-semibold text-slate-700" aria-hidden="true">
                    {{ mb_strtoupper(mb_substr($user->first_name ?: $user->name, 0, 1)) }}
                </div>
            @endif
            @if ($user->profile?->avatar_path)
                <button type="submit" form="avatar-remove-form" class="btn-small text-red-700">{{ __('ui.avatar_remove') }}</button>
            @endif
        </div>
    </x-settings-row>
    <x-settings-row :label="__('ui.avatar_upload')" for="avatar">
        <input id="avatar" type="file" name="avatar" required accept="image/jpeg,image/png,image/webp" aria-label="{{ __('ui.avatar') }}"
            class="block w-full cursor-pointer text-sm text-slate-600 file:mr-4 file:cursor-pointer file:rounded-md file:border-0 file:bg-slate-100 file:px-4 file:py-2 file:text-sm file:font-medium file:text-slate-900 hover:file:bg-slate-200">
        @error('avatar')
            <p class="mt-2 text-sm text-red-700">{{ $message }}</p>
        @enderror
    </x-settings-row>
</x-settings-panel>
@if ($user->profile?->avatar_path)
    <form id="avatar-remove-form" method="POST" action="{{ route('profile.avatar.destroy') }}">
        @csrf
        @method('DELETE')
    </form>
@endif

<x-settings-panel name="password" :title="__('ui.change_password')" :description="__('ui.settings_password_desc')" :heading="__('ui.change_password')"
    :action="route('profile.password.update')" method="PUT" :save="__('ui.change_password')" :has-error="$hasError(['current_password', 'password'])">
    @foreach (['current_password' => 'current-password', 'password' => 'new-password', 'password_confirmation' => 'new-password'] as $field => $autocomplete)
        <x-settings-row :label="__('ui.account_'.$field)" :for="'account_'.$field">
            <input id="account_{{ $field }}" type="password" name="{{ $field }}" required autocomplete="{{ $autocomplete }}" class="form-input">
        </x-settings-row>
    @endforeach
</x-settings-panel>

<x-settings-panel name="email" :title="__('ui.email_preferences')" :description="__('ui.settings_email_desc')" :heading="__('ui.email_preferences')"
    :action="route('profile.email-preferences.update')" method="PUT" :save="__('ui.admin_save')" :has-error="$hasError(['categories'])">
    @foreach (\App\Models\User::EMAIL_CATEGORIES as $category)
        <x-settings-row :label="__('ui.email_category_'.$category)" :for="'email_category_'.$category">
            <label class="relative inline-flex cursor-pointer items-center">
                <input id="email_category_{{ $category }}" type="checkbox" name="categories[]" value="{{ $category }}" @checked($user->email_preferences === null || in_array($category, $user->email_preferences, true)) class="peer sr-only" aria-label="{{ __('ui.email_category_'.$category) }}">
                <span class="h-6 w-11 rounded-full bg-slate-200 transition after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition peer-checked:bg-slate-900 peer-checked:after:translate-x-5 peer-focus-visible:ring-[3px] peer-focus-visible:ring-slate-400/30"></span>
            </label>
        </x-settings-row>
    @endforeach
</x-settings-panel>
