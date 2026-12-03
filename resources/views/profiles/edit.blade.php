@extends('layouts.app')

@section('title', __('ui.edit_profile'))

@section('content')
    @php($selectedTechnologies = old('technology_ids', $user->technologies->modelKeys()))
    <section class="mx-auto max-w-4xl px-5 py-12 lg:px-8">
        <div class="mb-8">
            <span class="text-sm font-bold uppercase tracking-[.18em] text-codinity-blue">{{ __('ui.member_area') }}</span>
            <h1 class="mt-3 text-3xl font-extrabold text-white">{{ __('ui.edit_profile') }}</h1>
            <p class="mt-2 text-slate-400">{{ __('ui.profile_edit_intro') }}</p>
        </div>

        <div class="rounded-2xl border border-white/10 bg-slate-900/70 p-6 sm:p-8">
            @include('auth.partials.form-errors')
            <form method="POST" action="{{ route('profile.update') }}" class="mt-6 space-y-8">
                @csrf
                @method('PUT')

                <section>
                    <h2 class="text-lg font-bold text-white">{{ __('ui.profile_basics') }}</h2>
                    <div class="mt-4 grid gap-5 sm:grid-cols-2">
                        <label class="block text-sm font-medium text-slate-300">{{ __('ui.first_name') }}
                            <input name="first_name" value="{{ old('first_name', $user->first_name) }}" required maxlength="80" autocomplete="given-name" class="form-input mt-2">
                        </label>
                        <label class="block text-sm font-medium text-slate-300">{{ __('ui.last_name') }}
                            <input name="last_name" value="{{ old('last_name', $user->last_name) }}" required maxlength="80" autocomplete="family-name" class="form-input mt-2">
                        </label>
                        <label class="block text-sm font-medium text-slate-300 sm:col-span-2">{{ __('ui.username') }}
                            <input name="username" value="{{ old('username', $user->username) }}" required minlength="3" maxlength="30" autocomplete="username" class="form-input mt-2">
                            <span class="mt-1 block text-xs text-slate-500">{{ __('ui.username_help') }}</span>
                        </label>
                        <label class="block text-sm font-medium text-slate-300 sm:col-span-2">{{ __('ui.bio') }}
                            <textarea name="bio" rows="4" maxlength="1000" class="form-input mt-2">{{ old('bio', $user->profile?->bio) }}</textarea>
                        </label>
                        <label class="block text-sm font-medium text-slate-300">{{ __('ui.location') }}
                            <input name="location" value="{{ old('location', $user->profile?->location) }}" maxlength="120" autocomplete="address-level2" class="form-input mt-2">
                        </label>
                        <label class="block text-sm font-medium text-slate-300">{{ __('ui.developer_level') }}
                            <select name="level" required class="form-input mt-2">
                                @foreach ($levels as $level)
                                    <option value="{{ $level }}" @selected(old('level', $user->profile?->level ?? 'beginner') === $level)>{{ __('ui.level_'.$level) }}</option>
                                @endforeach
                            </select>
                        </label>
                    </div>
                </section>

                <section>
                    <h2 class="text-lg font-bold text-white">{{ __('ui.links') }}</h2>
                    <div class="mt-4 grid gap-5 sm:grid-cols-2">
                        @foreach ([
                            'github_url' => __('ui.github'),
                            'gitlab_url' => __('ui.gitlab'),
                            'linkedin_url' => __('ui.linkedin'),
                            'portfolio_url' => __('ui.portfolio'),
                        ] as $field => $label)
                            <label class="block text-sm font-medium text-slate-300">{{ $label }}
                                <input type="url" name="{{ $field }}" value="{{ old($field, $user->profile?->{$field}) }}" maxlength="255" placeholder="https://" class="form-input mt-2">
                            </label>
                        @endforeach
                    </div>
                </section>

                <section>
                    <h2 class="text-lg font-bold text-white">{{ __('ui.technologies') }}</h2>
                    <p class="mt-1 text-sm text-slate-400">{{ __('ui.technologies_help') }}</p>
                    <div class="mt-4 space-y-5">
                        @foreach ($technologyGroups as $category => $technologies)
                            <fieldset>
                                <legend class="mb-2 text-xs font-bold uppercase tracking-wider text-slate-500">{{ __('ui.tech_category_'.$category) }}</legend>
                                <div class="flex flex-wrap gap-2">
                                    @foreach ($technologies as $technology)
                                        <label class="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-white/10 bg-slate-950/50 px-3 py-2 text-sm text-slate-300 transition hover:border-blue-400/30">
                                            <input type="checkbox" name="technology_ids[]" value="{{ $technology->id }}" @checked(in_array($technology->id, $selectedTechnologies)) class="rounded border-white/20 bg-slate-950 text-codinity-blue focus:ring-codinity-blue">
                                            {{ $technology->name }}
                                        </label>
                                    @endforeach
                                </div>
                            </fieldset>
                        @endforeach
                    </div>
                </section>

                <section class="rounded-xl border border-white/10 bg-slate-950/50 p-4">
                    <input type="hidden" name="is_public" value="0">
                    <label class="flex cursor-pointer items-start gap-3">
                        <input type="checkbox" name="is_public" value="1" @checked((bool) old('is_public', $user->profile?->is_public ?? true)) class="mt-1 rounded border-white/20 bg-slate-950 text-codinity-blue focus:ring-codinity-blue">
                        <span>
                            <span class="block text-sm font-semibold text-white">{{ __('ui.public_profile') }}</span>
                            <span class="mt-1 block text-sm leading-6 text-slate-400">{{ __('ui.public_profile_help') }}</span>
                        </span>
                    </label>
                </section>

                <div class="flex flex-col-reverse gap-3 border-t border-white/10 pt-6 sm:flex-row sm:justify-end">
                    <a href="{{ route('dashboard') }}" class="rounded-xl border border-white/10 px-5 py-3 text-center text-sm font-semibold text-slate-300 transition hover:bg-white/5">{{ __('ui.cancel') }}</a>
                    <button type="submit" class="rounded-xl bg-codinity-blue px-5 py-3 text-sm font-bold text-white transition hover:brightness-110">{{ __('ui.save_profile') }}</button>
                </div>
            </form>
        </div>
    </section>
@endsection
