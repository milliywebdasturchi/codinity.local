@foreach (['name_uz', 'name_ru'] as $field)
    <label class="block text-sm text-slate-700">{{ __('ui.plan_'.$field) }}
        <input name="{{ $field }}" value="{{ $plan->$field }}" required maxlength="100" class="field mt-2">
    </label>
@endforeach
@foreach (['features_uz', 'features_ru'] as $field)
    <label class="block text-sm text-slate-700">{{ __('ui.plan_'.$field) }}
        <textarea name="{{ $field }}" rows="4" maxlength="3000" class="field mt-2">{{ $plan->$field }}</textarea>
    </label>
@endforeach
<label class="block text-sm text-slate-700">{{ __('ui.plan_price') }}
    <input type="number" name="price" value="{{ $plan->price ?? 0 }}" min="0" required class="field mt-2">
</label>
<label class="block text-sm text-slate-700">{{ __('ui.plan_limit') }}
    <input type="number" name="active_challenge_limit" value="{{ $plan->active_challenge_limit }}" min="1" max="1000" class="field mt-2">
</label>
@foreach (['grants_premium', 'is_active'] as $field)
    <label class="block text-sm text-slate-700">{{ __('ui.plan_'.$field) }}
        <select name="{{ $field }}" class="field mt-2">
            <option value="0" @selected(! $plan->$field)>{{ __('ui.no_option') }}</option>
            <option value="1" @selected($plan->$field)>{{ __('ui.yes_option') }}</option>
        </select>
    </label>
@endforeach
