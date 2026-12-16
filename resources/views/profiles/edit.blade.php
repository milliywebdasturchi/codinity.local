@extends('layouts.app')

@section('title', auth()->user()->isStaff() ? __('ui.account_settings') : __('ui.settings'))

@section('content')
    @php
    $selectedTechnologies = old('technology_ids', $user->technologies->modelKeys());
    $isStaff = $user->isStaff();
    $hasError = fn (array $prefixes) => collect($errors->keys())->contains(fn ($key) => \Illuminate\Support\Str::startsWith($key, $prefixes));
    $groups = array_filter([
        [
            'label' => __('ui.settings_group_account'),
            'icon' => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
            'links' => [
                'basics' => __('ui.profile_basics'),
                'avatar' => __('ui.avatar'),
                'password' => __('ui.change_password'),
                'email' => __('ui.email_preferences'),
            ],
        ],
        $isStaff ? null : [
            'label' => __('ui.developer_profile'),
            'icon' => '<path d="m16 18 6-6-6-6"/><path d="m8 6-6 6 6 6"/>',
            'links' => [
                'links' => __('ui.links'),
                'technologies' => __('ui.technologies'),
            ],
        ],
    ]);
    @endphp
    <section @class(['container-page py-8' => ! $isStaff, 'page' => $isStaff])>
        <div class="mx-auto max-w-5xl" data-settings>
            <div class="flex flex-col gap-8 lg:flex-row lg:gap-10">
                {{-- Sidebar --}}
                <nav class="w-full shrink-0 lg:w-56" aria-label="{{ __('ui.settings') }}">
                    <p class="mb-3 text-xs font-medium text-slate-500">{{ __('ui.settings') }}</p>
                    <div class="space-y-4">
                        @foreach ($groups as $group)
                            <div>
                                <p class="flex items-center gap-2 text-sm font-medium text-slate-900">
                                    <svg class="h-4 w-4 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $group['icon'] !!}</svg>
                                    {{ $group['label'] }}
                                </p>
                                <ul class="mt-2 flex flex-wrap gap-1 lg:ml-2 lg:flex-col lg:gap-0.5 lg:border-l lg:border-slate-200 lg:pl-2">
                                    @foreach ($group['links'] as $key => $label)
                                        <li>
                                            <a href="#{{ $key }}" data-settings-link="{{ $key }}" class="block rounded-md px-2.5 py-1.5 text-sm text-slate-600 transition hover:bg-slate-100 hover:text-slate-900 aria-[current=true]:bg-slate-100 aria-[current=true]:font-medium aria-[current=true]:text-slate-900">{{ $label }}</a>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endforeach
                    </div>
                </nav>

                {{-- Content --}}
                <div class="min-w-0 flex-1 space-y-6">
                    @include('auth.partials.form-errors')

                    {{-- basics, links and technologies share one profile.update form so that no field is lost on save --}}
                    <form method="POST" action="{{ route('profile.update') }}" data-settings-keep-panel class="space-y-8">
                        @csrf
                        @method('PUT')

                        <x-settings-panel name="basics" :title="__('ui.profile_basics')" :description="__('ui.settings_basics_desc')" :heading="__('ui.profile_basics')" :save="__('ui.save_profile')" :has-error="$hasError(['first_name', 'last_name', 'username', 'bio', 'location', 'is_public', 'level'])">
                            <x-settings-row :label="__('ui.first_name')" for="first_name">
                                <input id="first_name" name="first_name" value="{{ old('first_name', $user->first_name) }}" required maxlength="80" autocomplete="given-name" class="form-input">
                            </x-settings-row>
                            <x-settings-row :label="__('ui.last_name')" for="last_name">
                                <input id="last_name" name="last_name" value="{{ old('last_name', $user->last_name) }}" required maxlength="80" autocomplete="family-name" class="form-input">
                            </x-settings-row>
                            <x-settings-row :label="__('ui.username')" :hint="__('ui.username_help')" for="username">
                                <input id="username" name="username" value="{{ old('username', $user->username) }}" required minlength="3" maxlength="30" autocomplete="username" class="form-input">
                            </x-settings-row>
                            @unless ($isStaff)
                                <x-settings-row :label="__('ui.bio')" for="bio">
                                    <textarea id="bio" name="bio" rows="4" maxlength="1000" class="form-input">{{ old('bio', $user->profile?->bio) }}</textarea>
                                </x-settings-row>
                                <x-settings-row :label="__('ui.location')" for="location">
                                    <input id="location" name="location" value="{{ old('location', $user->profile?->location) }}" maxlength="120" autocomplete="address-level2" class="form-input">
                                </x-settings-row>
                                <x-settings-row :label="__('ui.developer_level')" :hint="__('ui.developer_level_help')">
                                    <span class="chip">{{ __('ui.level_'.app(\App\Services\XpService::class)->summary($user)['level']) }}</span>
                                </x-settings-row>
                                <x-settings-row :label="__('ui.public_profile')" :hint="__('ui.public_profile_help')" for="is_public">
                                    <input type="hidden" name="is_public" value="0">
                                    <label class="relative inline-flex cursor-pointer items-center">
                                        <input id="is_public" type="checkbox" name="is_public" value="1" @checked((bool) old('is_public', $user->profile?->is_public ?? true)) class="peer sr-only" aria-label="{{ __('ui.public_profile') }}">
                                        <span class="h-6 w-11 rounded-full bg-slate-200 transition after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition peer-checked:bg-slate-900 peer-checked:after:translate-x-5 peer-focus-visible:ring-[3px] peer-focus-visible:ring-slate-400/30"></span>
                                    </label>
                                </x-settings-row>
                            @endunless
                        </x-settings-panel>

                        @unless ($isStaff)
                            <x-settings-panel name="links" :title="__('ui.links')" :description="__('ui.settings_links_desc')" :heading="__('ui.links')" :save="__('ui.save_profile')" :has-error="$hasError(['github_url', 'gitlab_url', 'linkedin_url', 'portfolio_url'])">
                                @foreach ([
                                    'github_url' => __('ui.github'),
                                    'gitlab_url' => __('ui.gitlab'),
                                    'linkedin_url' => __('ui.linkedin'),
                                    'portfolio_url' => __('ui.portfolio'),
                                ] as $field => $label)
                                    <x-settings-row :label="$label" :for="$field">
                                        <input id="{{ $field }}" type="url" name="{{ $field }}" value="{{ old($field, $user->profile?->{$field}) }}" maxlength="255" placeholder="https://" class="form-input">
                                    </x-settings-row>
                                @endforeach
                            </x-settings-panel>

                            <x-settings-panel name="technologies" :title="__('ui.technologies')" :description="__('ui.settings_technologies_desc')" :heading="__('ui.technologies')" :card-description="__('ui.technologies_help')" :save="__('ui.save_profile')" :has-error="$hasError(['technology_ids'])">
                                @foreach ($technologyGroups as $category => $technologies)
                                    <x-settings-row :label="__('ui.tech_category_'.$category)">
                                        <div class="flex flex-wrap gap-2">
                                            @foreach ($technologies as $technology)
                                                <label class="inline-flex cursor-pointer items-center gap-2 rounded-full border border-slate-200 bg-white px-3 py-1.5 text-sm text-slate-700 transition hover:bg-slate-50 has-[:checked]:border-slate-900 has-[:checked]:bg-slate-100 has-[:checked]:text-slate-900">
                                                    <input type="checkbox" name="technology_ids[]" value="{{ $technology->id }}" @checked(in_array($technology->id, $selectedTechnologies)) class="rounded border-slate-300 text-slate-900 focus:ring-slate-400">
                                                    {{ $technology->name }}
                                                </label>
                                            @endforeach
                                        </div>
                                    </x-settings-row>
                                @endforeach
                            </x-settings-panel>
                        @endunless
                    </form>

                    @include('profiles.partials.account', ['hasError' => $hasError])
                </div>
            </div>
        </div>
    </section>
@endsection
